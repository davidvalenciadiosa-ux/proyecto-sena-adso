<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use Trazo\Dominio\InsumoResuelto;
use Trazo\Nucleo\BaseDatos;

/**
 * Insumos vistos desde una marca.
 *
 * Toda consulta devuelve el insumo YA RESUELTO contra los ajustes de la
 * marca. Aquí es donde vive la regla «catálogo compartido más precio
 * propio»: ninguna capa de arriba tiene que saber que existen dos
 * tablas.
 *
 * Alcance de lo que ve una marca:
 *   - insumos del catálogo compartido (marca_id NULL)
 *   - insumos creados por ella (marca_id = suyo)
 * Nunca los insumos propios de otra marca.
 */
final class RepositorioInsumos
{
    /**
     * Los dos marcadores de marca tienen nombres completamente distintos
     * (no «:marca» y «:marca2») a propósito. Con marcadores nativos hay
     * que repetir el valor en dos parámetros, y un nombre que sea prefijo
     * de otro se presta a que una sustitución de texto rompa la consulta.
     */
    private const SELECT_BASE = '
        SELECT i.*, p.nombre AS proveedor_nombre,
               mi.precio           AS aj_precio,
               mi.minimo_compra    AS aj_minimo_compra,
               mi.costo_montaje    AS aj_costo_montaje,
               mi.ancho_tela_cm    AS aj_ancho_tela_cm,
               mi.gramaje_g_m2     AS aj_gramaje_g_m2,
               mi.unidad_venta     AS aj_unidad_venta,
               mi.proveedor_propio AS aj_proveedor_propio,
               mi.notas            AS aj_notas,
               mi.actualizado_en   AS aj_actualizado_en
          FROM insumos i
          JOIN proveedores p ON p.id = i.proveedor_id
          LEFT JOIN marca_insumos mi ON mi.insumo_id = i.id AND mi.marca_id = :marca_ajuste
         WHERE i.activo = 1
           AND (i.marca_id IS NULL OR i.marca_id = :marca_alcance)
    ';

    /**
     * Los dos parámetros de marca, siempre con el mismo valor.
     *
     * @return array<string, int>
     */
    private static function parametrosDeMarca(int $marcaId): array
    {
        return ['marca_ajuste' => $marcaId, 'marca_alcance' => $marcaId];
    }

    /**
     * @return array<int, InsumoResuelto>
     */
    public function todos(int $marcaId, ?string $categoria = null): array
    {
        $sql = self::SELECT_BASE;
        $parametros = self::parametrosDeMarca($marcaId);

        if ($categoria !== null) {
            $sql .= ' AND i.categoria = :categoria';
            $parametros['categoria'] = $categoria;
        }

        $sql .= ' ORDER BY i.categoria, i.nombre';

        return array_map(
            fn (array $fila): InsumoResuelto => $this->resolver($fila),
            BaseDatos::filas($sql, $parametros)
        );
    }

    /** @return array<int, InsumoResuelto> */
    public function telas(int $marcaId): array
    {
        return $this->todos($marcaId, 'tela');
    }

    public function buscar(int $marcaId, int $insumoId): ?InsumoResuelto
    {
        $fila = BaseDatos::fila(
            self::SELECT_BASE . ' AND i.id = :id',
            self::parametrosDeMarca($marcaId) + ['id' => $insumoId]
        );

        return $fila === null ? null : $this->resolver($fila);
    }

    /**
     * Devuelve varios insumos indexados por id.
     *
     * @param array<int, int> $ids
     * @return array<int, InsumoResuelto>
     */
    public function porIds(int $marcaId, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            return [];
        }

        // Un marcador nombrado por cada id. Los ids ya vienen convertidos
        // a entero y aun así no se interpolan en el SQL: lo único que se
        // construye dinámicamente son los nombres de los marcadores.
        $parametros = self::parametrosDeMarca($marcaId);
        $marcadores = [];

        foreach ($ids as $posicion => $id) {
            $marcadores[] = ":id{$posicion}";
            $parametros["id{$posicion}"] = $id;
        }

        $sql = self::SELECT_BASE . ' AND i.id IN (' . implode(',', $marcadores) . ')';

        $filas = BaseDatos::filas($sql, $parametros);

        $resultado = [];

        foreach ($filas as $fila) {
            $resultado[(int) $fila['id']] = $this->resolver($fila);
        }

        return $resultado;
    }

    /**
     * Guarda el precio propio de la marca sobre un insumo del catálogo.
     *
     * Un campo vacío se guarda como NULL, que significa «volver a heredar
     * del catálogo». Así deshacer una corrección es tan fácil como
     * borrarla del formulario.
     *
     * @param array<string, mixed> $valores
     */
    public function guardarAjuste(int $marcaId, int $insumoId, array $valores): void
    {
        $campos = [
            'precio', 'minimo_compra', 'costo_montaje',
            'ancho_tela_cm', 'gramaje_g_m2', 'unidad_venta',
            'proveedor_propio', 'notas',
        ];

        $datos = ['marca_id' => $marcaId, 'insumo_id' => $insumoId];

        foreach ($campos as $campo) {
            $valor = $valores[$campo] ?? null;
            $datos[$campo] = ($valor === '' || $valor === null) ? null : $valor;
        }

        $columnas = implode(', ', array_keys($datos));
        $marcadores = ':' . implode(', :', array_keys($datos));

        $actualiza = implode(', ', array_map(
            static fn (string $c): string => "{$c} = VALUES({$c})",
            $campos
        ));

        BaseDatos::consultar(
            "INSERT INTO marca_insumos ({$columnas}) VALUES ({$marcadores})
             ON DUPLICATE KEY UPDATE {$actualiza}",
            $datos
        );
    }

    /** Devuelve el insumo a heredar del catálogo por completo. */
    public function borrarAjuste(int $marcaId, int $insumoId): void
    {
        BaseDatos::consultar(
            'DELETE FROM marca_insumos WHERE marca_id = ? AND insumo_id = ?',
            [$marcaId, $insumoId]
        );
    }

    /**
     * Crea un insumo que solo existe para esta marca (un proveedor que el
     * catálogo compartido no tiene).
     *
     * @param array<string, mixed> $datos
     */
    public function crearPropio(int $marcaId, array $datos): int
    {
        BaseDatos::consultar(
            'INSERT INTO insumos
                (proveedor_id, marca_id, nombre, categoria, tipo_cobro, precio, unidad_venta,
                 minimo_compra, costo_montaje, ancho_tela_cm, tipo_ancho, gramaje_g_m2, composicion)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                (int) $datos['proveedor_id'],
                $marcaId,
                trim((string) $datos['nombre']),
                (string) $datos['categoria'],
                (string) $datos['tipo_cobro'],
                (float) $datos['precio'],
                (string) $datos['unidad_venta'],
                $datos['minimo_compra'] !== '' ? (int) $datos['minimo_compra'] : null,
                $datos['costo_montaje'] !== '' ? (float) $datos['costo_montaje'] : null,
                $datos['ancho_tela_cm'] !== '' ? (float) $datos['ancho_tela_cm'] : null,
                $datos['tipo_ancho'] !== '' ? (string) $datos['tipo_ancho'] : null,
                $datos['gramaje_g_m2'] !== '' ? (float) $datos['gramaje_g_m2'] : null,
                $datos['composicion'] !== '' ? (string) $datos['composicion'] : null,
            ]
        );

        return (int) BaseDatos::conexion()->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function proveedores(): array
    {
        return BaseDatos::filas('SELECT id, nombre, ciudad FROM proveedores ORDER BY nombre');
    }

    /**
     * Cuántos insumos del catálogo todavía usan precio prestado.
     *
     * @return array{propios: int, estimados: int}
     */
    public function resumenProcedencia(int $marcaId): array
    {
        $propios    = 0;
        $estimados  = 0;

        foreach ($this->todos($marcaId) as $insumo) {
            if ($insumo->precioEsEstimado()) {
                $estimados++;
            } else {
                $propios++;
            }
        }

        return ['propios' => $propios, 'estimados' => $estimados];
    }

    /**
     * Separa la fila plana en catálogo y ajuste.
     *
     * @param array<string, mixed> $fila
     */
    private function resolver(array $fila): InsumoResuelto
    {
        $ajuste = [];
        $catalogo = [];

        foreach ($fila as $columna => $valor) {
            if (str_starts_with($columna, 'aj_')) {
                $ajuste[substr($columna, 3)] = $valor;
            } else {
                $catalogo[$columna] = $valor;
            }
        }

        // Si todas las columnas del ajuste vienen nulas, no hay ajuste.
        $hayAjuste = array_filter($ajuste, static fn ($v): bool => $v !== null) !== [];

        return new InsumoResuelto($catalogo, $hayAjuste ? $ajuste : null);
    }
}
