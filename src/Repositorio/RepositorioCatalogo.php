<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use Trazo\Nucleo\BaseDatos;

/**
 * Catálogo de tipos de prenda: medidas base, piezas y escalado.
 *
 * Es de solo lectura desde la aplicación. Los tipos de prenda los define
 * el sistema, no las marcas: definir las piezas de un patrón y sus
 * fórmulas de corte es trabajo de patronaje, no de la persona que está
 * costeando.
 */
final class RepositorioCatalogo
{
    /** @return array<int, array<string, mixed>> */
    public function tiposPrenda(): array
    {
        return BaseDatos::filas(
            'SELECT id, slug, nombre, descripcion, talla_base, medidas_base, piezas
               FROM tipos_prenda WHERE activo = 1 ORDER BY id'
        );
    }

    public function tipoPrenda(int $id): ?array
    {
        return BaseDatos::fila(
            'SELECT id, slug, nombre, descripcion, talla_base, medidas_base, piezas
               FROM tipos_prenda WHERE id = ? AND activo = 1',
            [$id]
        );
    }

    /** @return array<string, float> */
    public function medidasBase(int $tipoPrendaId): array
    {
        $tipo = $this->tipoPrenda($tipoPrendaId);

        if ($tipo === null) {
            return [];
        }

        return array_map('floatval', BaseDatos::json($tipo['medidas_base']));
    }

    /** @return array<string, mixed> */
    public function piezas(int $tipoPrendaId): array
    {
        $tipo = $this->tipoPrenda($tipoPrendaId);

        return $tipo === null ? [] : BaseDatos::json($tipo['piezas']);
    }

    /**
     * Roles de tela que necesita esta prenda, deducidos de sus piezas.
     * Un hoodie devuelve ['principal', 'rib'].
     *
     * @return array<int, string>
     */
    public function rolesDeTela(int $tipoPrendaId): array
    {
        $piezas = $this->piezas($tipoPrendaId)['piezas'] ?? [];

        $roles = [];

        foreach ($piezas as $pieza) {
            $rol = (string) ($pieza['tela'] ?? 'principal');

            if (!in_array($rol, $roles, true)) {
                $roles[] = $rol;
            }
        }

        return $roles;
    }

    /**
     * Tallas del tipo de prenda con sus incrementos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function escalado(int $tipoPrendaId): array
    {
        return BaseDatos::filas(
            'SELECT talla, orden, es_base, deltas
               FROM tipo_prenda_escalado
              WHERE tipo_prenda_id = ? ORDER BY orden',
            [$tipoPrendaId]
        );
    }

    /**
     * Incrementos por talla, listos para el Escalador.
     *
     * @return array<string, array<string, float>>
     */
    public function deltasPorTalla(int $tipoPrendaId): array
    {
        $deltas = [];

        foreach ($this->escalado($tipoPrendaId) as $fila) {
            $deltas[(string) $fila['talla']] = array_map(
                'floatval',
                BaseDatos::json($fila['deltas'])
            );
        }

        return $deltas;
    }
}
