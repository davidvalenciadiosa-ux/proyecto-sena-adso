<?php

declare(strict_types=1);

namespace Trazo\Motor;

use Trazo\Nucleo\Parametros;

/**
 * Condiciones del tendido para un rol de tela.
 *
 * Cada tela tiene su propio ancho de rollo, así que cada rol de una
 * prenda se traza con su propio juego de parámetros. Un hoodie lleva
 * felpa de 1,80 m en el cuerpo y rib de 0,90 m en puños y pretina: son
 * dos trazos independientes que no se pueden sumar.
 */
final class ParametrosTrazo
{
    public readonly float $orilloCm;
    public readonly float $umbralProximidadCm;

    public function __construct(
        public readonly float $anchoTelaCm,
        public readonly float $eficienciaCorte,
        // Porcentaje: 10.0 significa 10%. El nombre lo dice y el código
        // lo respeta. Confundir 10 con 0.10 sería un error de factor 10
        // en todo el costeo.
        public readonly float $mermaPct,
        // Ajuste aprendido del histórico de producciones. 1.0 = sin
        // calibrar. Se aplica DESPUÉS de merma y eficiencia, y nunca se
        // mezcla con el consumo base (ver docs/decisiones.md, D-03).
        public readonly float $factorCalibracion = 1.0,
        ?float $orilloCm = null,
        ?float $umbralProximidadCm = null,
    ) {
        $this->orilloCm = $orilloCm ?? Parametros::numero('orillo_cm');
        $this->umbralProximidadCm = $umbralProximidadCm ?? Parametros::numero('umbral_proximidad_cm');

        if ($this->anchoTelaCm <= 0) {
            throw new ExcepcionConsumo('El ancho de tela debe ser mayor que cero.');
        }

        if ($this->anchoTelaCm <= $this->orilloCm) {
            throw new ExcepcionConsumo(
                'El ancho de tela (' . $this->anchoTelaCm . ' cm) no supera el orillo que se descuenta ('
                . $this->orilloCm . ' cm).'
            );
        }

        if ($this->eficienciaCorte <= 0 || $this->eficienciaCorte > 1) {
            throw new ExcepcionConsumo(
                'La eficiencia de corte debe estar entre 0 y 1. Recibido: ' . $this->eficienciaCorte
            );
        }

        if ($this->mermaPct < 0) {
            throw new ExcepcionConsumo('La merma no puede ser negativa.');
        }

        if ($this->factorCalibracion <= 0) {
            throw new ExcepcionConsumo('El factor de calibración debe ser mayor que cero.');
        }
    }

    /**
     * Ancho realmente aprovechable, en milímetros enteros.
     * El orillo es el borde tejido del rollo: existe pero no se corta.
     */
    public function anchoUtilMm(): int
    {
        return Pieza::aMilimetros($this->anchoTelaCm - $this->orilloCm);
    }

    public function anchoUtilCm(): float
    {
        return $this->anchoTelaCm - $this->orilloCm;
    }

    /** Copia con otro factor de calibración (para comparar escenarios). */
    public function conFactorCalibracion(float $factor): self
    {
        return new self(
            $this->anchoTelaCm,
            $this->eficienciaCorte,
            $this->mermaPct,
            $factor,
            $this->orilloCm,
            $this->umbralProximidadCm,
        );
    }
}
