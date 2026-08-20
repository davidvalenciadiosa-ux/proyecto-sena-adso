<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Costo de un insumo dentro de un lote concreto.
 *
 * Guarda el costo del lote Y el costo por prenda, más una explicación en
 * texto de cómo se llegó a ese número. La explicación no es adorno: si
 * una marquilla cuesta $4.000 por prenda porque el proveedor exige
 * comprar 100 y el lote es de 10, el usuario necesita ver eso escrito
 * para entender que la solución es producir más, no cambiar de marquilla.
 */
final class CostoInsumo
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $tipoCobro,
        public readonly float $costoLote,
        public readonly float $costoUnitario,
        public readonly float $cantidadComprada,
        public readonly string $unidadComprada,
        public readonly string $explicacion,
        /** true cuando el proveedor obliga a comprar más de lo necesario. */
        public readonly bool $hayDesperdicioPorMinimo = false,
        /** true cuando el precio salió del catálogo y no de la marca. */
        public readonly bool $precioEsEstimado = false,
    ) {
    }
}
