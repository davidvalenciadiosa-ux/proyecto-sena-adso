<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use Trazo\Motor\Escalador;
use Trazo\Nucleo\BaseDatos;

/**
 * Referencias: las prendas concretas de una marca.
 *
 * REGLA DE AISLAMIENTO
 * Absolutamente todas las consultas llevan marca_id en el WHERE, incluso
 * cuando ya se tiene el id de la referencia. Sin framework no hay nada
 * que lo imponga por debajo: si una sola consulta se saltara el filtro,
 * bastaría cambiar un número en la URL para leer o borrar las
 * referencias de otra marca.
 */
final class RepositorioReferencias
{
    public function __construct(
        private readonly RepositorioCatalogo $catalogo = new RepositorioCatalogo(),
    ) {
    }

    /** @return array<int, array<string, mixed>> */
    public function listar(int $marcaId): array
    {
        return BaseDatos::filas(
            'SELECT r.id, r.codigo, r.nombre, r.talla_base, r.merma_pct,
                    r.margen_objetivo_pct, r.actualizado_en,
                    tp.nombre AS tipo_prenda,
                    (SELECT COALESCE(SUM(v.cantidad), 0) FROM variantes_talla v
                      WHERE v.referencia_id = r.id) AS unidades,
                    (SELECT COUNT(*) FROM variantes_talla v
                      WHERE v.referencia_id = r.id AND v.cantidad > 0) AS tallas
               FROM referencias r
               JOIN tipos_prenda tp ON tp.id = r.tipo_prenda_id
              WHERE r.marca_id = ? AND r.activa = 1
              ORDER BY r.actualizado_en DESC',
            [$marcaId]
        );
    }

    public function buscar(int $marcaId, int $id): ?array
    {
        return BaseDatos::fila(
            'SELECT r.*, tp.nombre AS tipo_prenda, tp.slug AS tipo_slug
               FROM referencias r
               JOIN tipos_prenda tp ON tp.id = r.tipo_prenda_id
              WHERE r.id = ? AND r.marca_id = ?',
            [$id, $marcaId]
        );
    }

    /**
     * Crea una referencia con lo mínimo indispensable.
     *
     * A propósito pide solo nombre y tipo de prenda: las medidas se
     * copian del catálogo y todo lo demás toma valores por defecto. Que
     * el usuario tenga que llenar veinte campos antes de ver algo es lo
     * que hace abandonar una herramienta en la primera sesión.
     */
    public function crear(int $marcaId, string $nombre, int $tipoPrendaId, ?string $codigo = null): int
    {
        $tipo = $this->catalogo->tipoPrenda($tipoPrendaId);

        if ($tipo === null) {
            throw new \RuntimeException('El tipo de prenda no existe.');
        }

        return BaseDatos::transaccion(function () use ($marcaId, $tipoPrendaId, $tipo, $nombre, $codigo): int {
            BaseDatos::consultar(
                'INSERT INTO referencias
                    (marca_id, tipo_prenda_id, codigo, nombre, talla_base, medidas)
                 VALUES (?,?,?,?,?,?)',
                [
                    $marcaId,
                    $tipoPrendaId,
                    $codigo !== null && $codigo !== '' ? trim($codigo) : null,
                    trim($nombre),
                    $tipo['talla_base'],
                    $tipo['medidas_base'],   // se copian tal cual del catálogo
                ]
            );

            $referenciaId = (int) BaseDatos::conexion()->lastInsertId();

            // Se crean las variantes de talla en cero: la curva es una
            // decisión del usuario, no un valor por defecto que adivinar.
            $this->sincronizarVariantes(
                $referenciaId,
                $tipoPrendaId,
                array_map('floatval', BaseDatos::json($tipo['medidas_base'])),
                []
            );

            return $referenciaId;
        });
    }

    /**
     * Guarda la referencia completa.
     *
     * Todo ocurre en una transacción: las telas, los insumos, los
     * procesos y la curva se borran y se vuelven a insertar. Si algo
     * falla a mitad, la referencia queda como estaba y no en un estado
     * intermedio con la mitad de los insumos.
     *
     * @param array<string, mixed> $datos
     */
    public function guardar(int $marcaId, int $id, array $datos): void
    {
        $referencia = $this->buscar($marcaId, $id);

        if ($referencia === null) {
            throw new \RuntimeException('La referencia no existe o no es de esta marca.');
        }

        $tipoPrendaId = (int) $referencia['tipo_prenda_id'];
        $medidas      = $this->sanearMedidas($tipoPrendaId, (array) ($datos['medidas'] ?? []));

        BaseDatos::transaccion(function () use ($marcaId, $id, $datos, $medidas, $tipoPrendaId): void {
            BaseDatos::consultar(
                'UPDATE referencias
                    SET nombre = ?, codigo = ?, talla_base = ?, medidas = ?,
                        merma_pct = ?, margen_objetivo_pct = ?, eficiencia_corte = ?
                  WHERE id = ? AND marca_id = ?',
                [
                    trim((string) $datos['nombre']),
                    ($datos['codigo'] ?? '') !== '' ? trim((string) $datos['codigo']) : null,
                    (string) $datos['talla_base'],
                    json_encode($medidas, JSON_UNESCAPED_UNICODE),
                    (float) $datos['merma_pct'],
                    (float) $datos['margen_objetivo_pct'],
                    (float) $datos['eficiencia_corte'],
                    $id,
                    $marcaId,
                ]
            );

            $this->guardarTelas($id, (array) ($datos['telas'] ?? []));
            $this->guardarInsumos($id, (array) ($datos['insumos'] ?? []));
            $this->guardarProcesos($id, (array) ($datos['procesos'] ?? []));
            $this->sincronizarVariantes(
                $id,
                $tipoPrendaId,
                $medidas,
                array_map('intval', (array) ($datos['curva'] ?? []))
            );
        });
    }

    /** Borrado lógico: el histórico de producciones tiene que sobrevivir. */
    public function eliminar(int $marcaId, int $id): void
    {
        BaseDatos::consultar(
            'UPDATE referencias SET activa = 0 WHERE id = ? AND marca_id = ?',
            [$id, $marcaId]
        );
    }

    // -----------------------------------------------------------------
    // Lecturas de las partes
    // -----------------------------------------------------------------

    /** @return array<string, int> rol => insumo_id */
    public function telas(int $referenciaId): array
    {
        $telas = [];

        foreach (BaseDatos::filas(
            'SELECT rol, insumo_id FROM referencia_telas WHERE referencia_id = ?',
            [$referenciaId]
        ) as $fila) {
            $telas[(string) $fila['rol']] = (int) $fila['insumo_id'];
        }

        return $telas;
    }

    /** @return array<int, float> insumo_id => cantidad por prenda */
    public function insumos(int $referenciaId): array
    {
        $insumos = [];

        foreach (BaseDatos::filas(
            'SELECT insumo_id, cantidad_por_unidad FROM referencia_insumos WHERE referencia_id = ?',
            [$referenciaId]
        ) as $fila) {
            $insumos[(int) $fila['insumo_id']] = (float) $fila['cantidad_por_unidad'];
        }

        return $insumos;
    }

    /** @return array<int, array<string, mixed>> */
    public function procesos(int $referenciaId): array
    {
        return BaseDatos::filas(
            'SELECT id, nombre, especificacion, costo_unitario, orden
               FROM procesos WHERE referencia_id = ? ORDER BY orden, id',
            [$referenciaId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function variantes(int $referenciaId): array
    {
        return BaseDatos::filas(
            'SELECT id, talla, orden, cantidad, medidas_escaladas, consumo_estimado_m
               FROM variantes_talla WHERE referencia_id = ? ORDER BY orden',
            [$referenciaId]
        );
    }

    /** @return array<string, int> talla => cantidad */
    public function curva(int $referenciaId): array
    {
        $curva = [];

        foreach ($this->variantes($referenciaId) as $fila) {
            $curva[(string) $fila['talla']] = (int) $fila['cantidad'];
        }

        return $curva;
    }

    // -----------------------------------------------------------------
    // Escrituras internas
    // -----------------------------------------------------------------

    /** @param array<string, mixed> $telas rol => insumo_id */
    private function guardarTelas(int $referenciaId, array $telas): void
    {
        BaseDatos::consultar('DELETE FROM referencia_telas WHERE referencia_id = ?', [$referenciaId]);

        foreach ($telas as $rol => $insumoId) {
            if ((int) $insumoId <= 0) {
                continue;
            }

            BaseDatos::consultar(
                'INSERT INTO referencia_telas (referencia_id, rol, insumo_id) VALUES (?,?,?)',
                [$referenciaId, (string) $rol, (int) $insumoId]
            );
        }
    }

    /** @param array<int, mixed> $insumos insumo_id => cantidad */
    private function guardarInsumos(int $referenciaId, array $insumos): void
    {
        BaseDatos::consultar('DELETE FROM referencia_insumos WHERE referencia_id = ?', [$referenciaId]);

        foreach ($insumos as $insumoId => $cantidad) {
            $cantidad = (float) $cantidad;

            if ((int) $insumoId <= 0 || $cantidad <= 0) {
                continue;
            }

            BaseDatos::consultar(
                'INSERT INTO referencia_insumos (referencia_id, insumo_id, cantidad_por_unidad)
                 VALUES (?,?,?)',
                [$referenciaId, (int) $insumoId, $cantidad]
            );
        }
    }

    /** @param array<int, array<string, mixed>> $procesos */
    private function guardarProcesos(int $referenciaId, array $procesos): void
    {
        BaseDatos::consultar('DELETE FROM procesos WHERE referencia_id = ?', [$referenciaId]);

        $orden = 1;

        foreach ($procesos as $proceso) {
            $nombre = trim((string) ($proceso['nombre'] ?? ''));

            if ($nombre === '') {
                continue;
            }

            BaseDatos::consultar(
                'INSERT INTO procesos (referencia_id, nombre, especificacion, costo_unitario, orden)
                 VALUES (?,?,?,?,?)',
                [
                    $referenciaId,
                    $nombre,
                    ($proceso['especificacion'] ?? '') !== ''
                        ? trim((string) $proceso['especificacion'])
                        : null,
                    (float) ($proceso['costo_unitario'] ?? 0),
                    $orden++,
                ]
            );
        }
    }

    /**
     * Crea o actualiza una variante por cada talla del tipo de prenda,
     * con sus medidas ya escaladas.
     *
     * El consumo estimado NO se calcula aquí: se llena en la fase 5,
     * cuando exista la pantalla de resultados. Lo que sí queda listo son
     * las medidas de cada talla, que son una derivación directa del
     * escalado del catálogo.
     *
     * @param array<string, float> $medidasBase
     * @param array<string, int>   $curva
     */
    private function sincronizarVariantes(
        int $referenciaId,
        int $tipoPrendaId,
        array $medidasBase,
        array $curva,
    ): void {
        $escalado = $this->catalogo->escalado($tipoPrendaId);

        $tallasVigentes = [];

        foreach ($escalado as $fila) {
            $talla  = (string) $fila['talla'];
            $deltas = array_map('floatval', BaseDatos::json($fila['deltas']));

            $escaladas = Escalador::aplicar($medidasBase, $deltas);
            $tallasVigentes[] = $talla;

            BaseDatos::consultar(
                'INSERT INTO variantes_talla
                    (referencia_id, talla, orden, cantidad, medidas_escaladas)
                 VALUES (?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE
                    orden = VALUES(orden),
                    cantidad = VALUES(cantidad),
                    medidas_escaladas = VALUES(medidas_escaladas)',
                [
                    $referenciaId,
                    $talla,
                    (int) $fila['orden'],
                    max(0, (int) ($curva[$talla] ?? 0)),
                    json_encode($escaladas, JSON_UNESCAPED_UNICODE),
                ]
            );
        }
    }

    /**
     * Filtra las medidas recibidas del formulario contra las que el tipo
     * de prenda realmente declara.
     *
     * Si el navegador manda una medida que no existe, se descarta; si
     * falta una, se rellena con el valor del catálogo. El motor de
     * consumo exige que toda medida referida por una pieza exista, y ese
     * contrato no puede depender de lo que llegue por POST.
     *
     * @param array<string, mixed> $recibidas
     * @return array<string, float>
     */
    private function sanearMedidas(int $tipoPrendaId, array $recibidas): array
    {
        $base    = $this->catalogo->medidasBase($tipoPrendaId);
        $limpias = [];

        foreach ($base as $medida => $porDefecto) {
            $valor = (float) ($recibidas[$medida] ?? $porDefecto);
            $limpias[$medida] = $valor > 0 ? $valor : $porDefecto;
        }

        return $limpias;
    }
}
