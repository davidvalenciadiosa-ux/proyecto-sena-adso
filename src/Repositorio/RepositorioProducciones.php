<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use Trazo\Nucleo\BaseDatos;
use Trazo\Servicio\ContextoReferencia;

/**
 * Producciones: el puente entre lo que TRAZO estimó y lo que pasó.
 *
 * ---------------------------------------------------------------------
 * POR QUÉ ESTA TABLA ES EL PROYECTO
 * ---------------------------------------------------------------------
 * Todo lo demás —el trazo, los umbrales, la curva de escala— calcula
 * desde la geometría. Eso ya lo hace, a su manera, el software del
 * mercado. Lo único que TRAZO tiene y nadie más es esta tabla: el
 * registro de lo que el taller gastó de verdad.
 *
 * Y hay un riesgo que ninguna cantidad de ingeniería resuelve: si
 * registrar ese número cuesta trabajo, no se registra. Por eso la
 * producción nace con un token propio y el cierre pide UN dato por tela.
 * Todo lo demás es opcional.
 */
final class RepositorioProducciones
{
    /**
     * Abre una producción congelando el estimado SIN calibrar.
     *
     * El consumo base es la línea contra la que se medirá el real. Tiene
     * que ser el crudo, no el ya corregido: si se guardara el calibrado,
     * cada factor nuevo se mediría contra una línea que ya venía movida,
     * los factores se compondrían y el promedio acabaría convergiendo a
     * 1,0 — borrando exactamente lo aprendido.
     *
     * @return array{id: int, token: string}
     */
    public function abrir(
        int $marcaId,
        ContextoReferencia $contexto,
        ?string $fechaPactada,
        ?string $tallerNombre,
        ?int $tallerId = null,
    ): array {
        $referencia = $contexto->referencia;

        // Estimado SIN calibrar: es la línea base.
        $parametrosBase = $contexto->parametrosPorRol(calibrado: false);
        // Y el que se le mostró al usuario, ya corregido con el histórico.
        $parametrosFinal = $contexto->parametrosPorRol(calibrado: true);
        $factores        = $contexto->factoresPorRol();

        $medidas = $contexto->medidasPorTalla();
        $curva   = $contexto->curva();

        $base  = [];
        $final = [];

        foreach ($contexto->tallasDelLote() as $fila) {
            $talla = $fila['talla'];

            $rBase = $contexto->motorConsumo($medidas[$talla])
                ->calcular($parametrosBase, $fila['cantidad'], $talla, false);
            $rFinal = $contexto->motorConsumo($medidas[$talla])
                ->calcular($parametrosFinal, $fila['cantidad'], $talla, false);

            foreach ($rBase->roles() as $rol) {
                $base[$rol]  = ($base[$rol]  ?? 0) + $rBase->tela($rol)->metrosFinal;
                $final[$rol] = ($final[$rol] ?? 0) + $rFinal->tela($rol)->metrosFinal;
            }
        }

        return BaseDatos::transaccion(function () use (
            $referencia, $contexto, $fechaPactada, $tallerNombre, $tallerId,
            $curva, $base, $final, $factores
        ): array {
            $token = RepositorioFichas::nuevoToken();

            $sql = "INSERT INTO producciones
                    (referencia_id, taller_id, tipo_prenda_id, unidades_planeadas, curva_tallas,
                     fecha_creada, fecha_pactada,
                     consumo_estimado_base_m, factor_aplicado, consumo_estimado_m,
                     estado, taller_nombre, token_cierre)
                 VALUES (?,?,?,?,?,CURDATE(),?,?,?,?,'abierta',?,?)";

            BaseDatos::consultar($sql, [
                (int) $referencia['id'],
                $tallerId,
                (int) $referencia['tipo_prenda_id'],
                array_sum($curva),
                json_encode($curva, JSON_UNESCAPED_UNICODE),
                ($fechaPactada !== null && $fechaPactada !== '') ? $fechaPactada : null,
                round(array_sum($base), 3),
                round(array_sum($final) / max(0.0001, array_sum($base)), 4),
                round(array_sum($final), 3),
                ($tallerNombre !== null && $tallerNombre !== '') ? $tallerNombre : null,
                $token,
            ]);

            $produccionId = (int) BaseDatos::conexion()->lastInsertId();

            // El detalle por tela es lo que la calibración necesita: un
            // hoodie mezcla felpa con rib y un solo número no significa nada.
            foreach ($contexto->rolesConInsumo() as $rol => $insumoId) {
                BaseDatos::consultar(
                    'INSERT INTO produccion_consumos
                        (produccion_id, rol, insumo_id,
                         consumo_estimado_base_m, factor_aplicado, consumo_estimado_m)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $produccionId,
                        $rol,
                        $insumoId,
                        round($base[$rol] ?? 0, 3),
                        round($factores[$rol]['factor'] ?? 1.0, 4),
                        round($final[$rol] ?? 0, 3),
                    ]
                );
            }

            return ['id' => $produccionId, 'token' => $token];
        });
    }

    /**
     * Registra el consumo real. ES LA ESCRITURA MÁS IMPORTANTE DEL SISTEMA.
     *
     * Recibe un número por tela y nada más. Todo lo demás —unidades
     * conformes, defectos, fecha, notas— es opcional y puede llegar
     * vacío sin que eso impida cerrar la producción.
     *
     * @param array<string, float> $metrosPorRol
     * @param array<string, mixed> $opcionales
     */
    public function registrarConsumo(int $produccionId, array $metrosPorRol, array $opcionales = []): void
    {
        BaseDatos::transaccion(function () use ($produccionId, $metrosPorRol, $opcionales): void {
            $total = 0.0;

            foreach ($metrosPorRol as $rol => $metros) {
                if ((float) $metros <= 0) {
                    continue;
                }

                BaseDatos::consultar(
                    'UPDATE produccion_consumos SET consumo_real_m = ?
                      WHERE produccion_id = ? AND rol = ?',
                    [round((float) $metros, 3), $produccionId, (string) $rol]
                );

                $total += (float) $metros;
            }

            $sql = "UPDATE producciones
                       SET consumo_real_m     = ?,
                           unidades_conformes = ?,
                           unidades_defecto   = ?,
                           fecha_entregada    = COALESCE(?, CURDATE()),
                           notas              = COALESCE(?, notas),
                           estado             = 'entregada'
                     WHERE id = ?";

            BaseDatos::consultar($sql, [
                round($total, 3),
                ($opcionales['unidades_conformes'] ?? '') !== '' ? (int) $opcionales['unidades_conformes'] : null,
                ($opcionales['unidades_defecto'] ?? '') !== '' ? (int) $opcionales['unidades_defecto'] : null,
                ($opcionales['fecha_entregada'] ?? '') !== '' ? $opcionales['fecha_entregada'] : null,
                ($opcionales['notas'] ?? '') !== '' ? trim((string) $opcionales['notas']) : null,
                $produccionId,
            ]);
        });
    }

    // -----------------------------------------------------------------
    // Lecturas
    // -----------------------------------------------------------------

    /** @return array<string, mixed>|null */
    public function porToken(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9\-_]{40,50}$/', $token)) {
            return null;
        }

        return BaseDatos::fila(
            'SELECT p.*, r.nombre AS referencia_nombre, r.marca_id, m.nombre AS marca_nombre
               FROM producciones p
               JOIN referencias r ON r.id = p.referencia_id
               JOIN marcas m      ON m.id = r.marca_id
              WHERE p.token_cierre = ?',
            [$token]
        );
    }

    /** @return array<string, mixed>|null */
    public function buscar(int $marcaId, int $id): ?array
    {
        return BaseDatos::fila(
            'SELECT p.*, r.nombre AS referencia_nombre, r.marca_id, m.nombre AS marca_nombre
               FROM producciones p
               JOIN referencias r ON r.id = p.referencia_id
               JOIN marcas m      ON m.id = r.marca_id
              WHERE p.id = ? AND r.marca_id = ?',
            [$id, $marcaId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function consumos(int $produccionId): array
    {
        return BaseDatos::filas(
            'SELECT pc.*, i.nombre AS insumo_nombre, i.ancho_tela_cm
               FROM produccion_consumos pc
               JOIN insumos i ON i.id = pc.insumo_id
              WHERE pc.produccion_id = ?
              ORDER BY pc.id',
            [$produccionId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function listar(int $marcaId, ?int $referenciaId = null): array
    {
        $sql = "SELECT p.*, r.nombre AS referencia_nombre
                  FROM producciones p
                  JOIN referencias r ON r.id = p.referencia_id
                 WHERE r.marca_id = ?";
        $par = [$marcaId];

        if ($referenciaId !== null) {
            $sql .= ' AND p.referencia_id = ?';
            $par[] = $referenciaId;
        }

        return BaseDatos::filas(
            $sql . " ORDER BY p.estado = 'entregada', p.fecha_pactada IS NULL, p.fecha_pactada, p.id DESC",
            $par
        );
    }

    /**
     * Producciones abiertas cuya fecha pactada ya llegó.
     *
     * El momento importa tanto como el formulario. La fecha pactada ya
     * está en el sistema, así que ese día TRAZO puede acordarse solo en
     * vez de esperar a que alguien se acuerde. Un dato que hay que
     * recordar registrar es un dato que no se registra.
     *
     * @return array<int, array<string, mixed>>
     */
    public function vencidas(int $marcaId): array
    {
        return BaseDatos::filas(
            "SELECT p.*, r.nombre AS referencia_nombre
               FROM producciones p
               JOIN referencias r ON r.id = p.referencia_id
              WHERE r.marca_id = ? AND p.estado = 'abierta'
                AND p.fecha_pactada IS NOT NULL AND p.fecha_pactada <= CURDATE()
              ORDER BY p.fecha_pactada",
            [$marcaId]
        );
    }

    public function cancelar(int $marcaId, int $id): void
    {
        BaseDatos::consultar(
            "UPDATE producciones p
               JOIN referencias r ON r.id = p.referencia_id
                SET p.estado = 'cancelada'
              WHERE p.id = ? AND r.marca_id = ? AND p.estado = 'abierta'",
            [$id, $marcaId]
        );
    }

    /**
     * Días de atraso. La puntualidad NO se pregunta: sale de comparar la
     * fecha pactada con la de entrega. Negativo significa que el taller
     * se adelantó.
     */
    public static function diasDeAtraso(?string $pactada, ?string $entregada): ?int
    {
        if ($pactada === null || $entregada === null) {
            return null;
        }

        $p = strtotime($pactada);
        $e = strtotime($entregada);

        if ($p === false || $e === false) {
            return null;
        }

        return (int) round(($e - $p) / 86400);
    }
}
