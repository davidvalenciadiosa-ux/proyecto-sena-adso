<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Costo unitario de una talla dentro del lote.
 *
 * Lo único que varía realmente entre tallas es la tela: una XL consume
 * más que una S. Los insumos por unidad, los costos fijos prorrateados y
 * los procesos son idénticos para todas. Se guardan separados para que
 * el usuario vea de dónde sale la diferencia.
 */
final class CostoTalla
{
    /**
     * @param array<string, float> $metrosPorRol   rol de tela => metros del lote de esta talla
     * @param array<string, float> $costoTelaPorRol rol de tela => costo por prenda
     */
    public function __construct(
        public readonly string $talla,
        public readonly int $cantidad,
        public readonly array $metrosPorRol,
        public readonly array $costoTelaPorRol,
        public readonly float $costoTelaUnitario,
        public readonly float $costoInsumosUnitario,
        public readonly float $costoProcesosUnitario,
        public readonly float $costoUnitario,
        public readonly float $precioSugerido,
    ) {
    }

    /** Metros de una tela por prenda de esta talla. */
    public function metrosPorUnidad(string $rol): float
    {
        if ($this->cantidad <= 0) {
            return 0.0;
        }

        return ($this->metrosPorRol[$rol] ?? 0.0) / $this->cantidad;
    }

    /** Costo total de esta talla dentro del lote. */
    public function costoTotal(): float
    {
        return $this->costoUnitario * $this->cantidad;
    }

    /** Qué porcentaje del costo unitario es tela. */
    public function pesoDeLaTela(): float
    {
        return $this->costoUnitario > 0 ? $this->costoTelaUnitario / $this->costoUnitario : 0.0;
    }
}
