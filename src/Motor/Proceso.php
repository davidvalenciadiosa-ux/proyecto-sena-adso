<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Un proceso de confección con su costo por prenda.
 *
 * Los procesos se cobran igual para todas las tallas: el taller cobra lo
 * mismo por confeccionar una S que una XL. Por eso no dependen de la
 * talla y no llevan fórmula: son un valor por prenda.
 */
final class Proceso
{
    public function __construct(
        public readonly string $nombre,
        public readonly float $costoUnitario,
        public readonly ?string $especificacion = null,
    ) {
        if ($this->costoUnitario < 0) {
            throw new ExcepcionCosto("El proceso «{$this->nombre}» tiene un costo negativo.");
        }
    }
}
