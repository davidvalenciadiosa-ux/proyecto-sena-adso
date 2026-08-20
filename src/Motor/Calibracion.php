<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Estado de calibración de un par (tipo de prenda, insumo).
 *
 * Es inmutable: incorporar una observación devuelve un estado nuevo. Así
 * el histórico nunca se modifica por accidente y el motor se puede
 * probar sin base de datos.
 *
 * Se guardan suma y número de muestras, no solo el promedio, para poder
 * recalcularlo de forma incremental sin recorrer todo el histórico. Y se
 * guardan mínimo y máximo observados porque un factor promedio de 1,08
 * significa cosas muy distintas si las muestras fueron 1,07 y 1,09 o si
 * fueron 0,80 y 1,36: en el segundo caso el taller es impredecible y el
 * promedio no describe nada.
 */
final class Calibracion
{
    public function __construct(
        public readonly float $factorAjuste = 1.0,
        public readonly int $muestras = 0,
        public readonly float $sumaFactores = 0.0,
        public readonly ?float $factorMin = null,
        public readonly ?float $factorMax = null,
    ) {
    }

    public static function vacia(): self
    {
        return new self();
    }

    /** Amplitud entre la mejor y la peor muestra. Mide qué tan confiable es el promedio. */
    public function dispersion(): ?float
    {
        if ($this->factorMin === null || $this->factorMax === null) {
            return null;
        }

        return $this->factorMax - $this->factorMin;
    }

    /** Desvío del promedio respecto de 1: +0.08 es «se consume 8 % más de lo estimado». */
    public function desvio(): float
    {
        return $this->factorAjuste - 1.0;
    }
}
