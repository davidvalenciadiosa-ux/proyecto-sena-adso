<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Un punto de la curva de escala.
 *
 * La curva responde a la pregunta que el usuario no sabe que tiene que
 * hacerse: «¿cuánto me costaría cada prenda si produjera más?». Cada
 * punto recalcula TODO desde cero —incluido el trazo de tela— porque los
 * costos fijos (montaje de estampado, mínimos de compra, hilo por lote)
 * se reparten entre más unidades y el consumo de tela también cambia al
 * anidarse más piezas por fila.
 */
final class PuntoEscala
{
    public function __construct(
        public readonly int $unidades,
        public readonly float $costoUnitario,
        public readonly float $precioSugerido,
        public readonly float $inversionTotal,
        /** @var array<string, float> rol de tela => metros por prenda */
        public readonly array $metrosPorUnidad,
        /** Marca el tamaño de lote que el usuario tiene configurado ahora. */
        public readonly bool $esLoteActual = false,
    ) {
    }

    /**
     * Variación del costo unitario frente a otro punto de la curva.
     * Negativo significa que sale más barato.
     */
    public function variacionFrenteA(self $referencia): float
    {
        if ($referencia->costoUnitario <= 0) {
            return 0.0;
        }

        return ($this->costoUnitario / $referencia->costoUnitario) - 1;
    }
}
