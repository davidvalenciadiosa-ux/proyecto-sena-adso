<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Aviso de umbral de ancho de tela.
 *
 * Es la funcionalidad que distingue a TRAZO de una calculadora: el
 * consumo de tela NO crece de forma continua con las medidas. Mientras
 * una pieza siga cabiendo el mismo número de veces a lo ancho del rollo,
 * ensancharla no cuesta nada. En el milímetro en que deja de caber, la
 * longitud de esa pieza se DUPLICA de golpe.
 *
 * El porcentaje del salto nunca va escrito a mano: se calcula
 * reejecutando el trazo completo con la hipótesis.
 */
final class AvisoUmbral
{
    /** La pieza está a punto de dejar de caber: el consumo va a subir. */
    public const TIPO_RIESGO = 'riesgo';

    /** Cediendo unos centímetros se gana una pieza por fila: el consumo baja. */
    public const TIPO_AHORRO = 'ahorro';

    public function __construct(
        public readonly string $tipo,
        public readonly string $rolTela,
        public readonly string $piezaClave,
        public readonly string $piezaNombre,
        public readonly float $anchoTelaCm,
        public readonly int $piezasPorFilaActual,
        public readonly int $piezasPorFilaAlternativo,
        public readonly float $anchoPiezaActualCm,
        public readonly float $anchoPiezaLimiteCm,
        public readonly float $diferenciaCm,
        /** Variación del consumo del rol: +0.667 es +66,7%. */
        public readonly float $variacionConsumo,
        public readonly ?string $medida = null,
        public readonly ?float $medidaActualCm = null,
        public readonly ?float $medidaLimiteCm = null,
    ) {
    }

    public function variacionPct(): float
    {
        return $this->variacionConsumo * 100;
    }

    /**
     * Mensaje listo para mostrar al usuario.
     *
     * Se redacta sobre la medida que el usuario manipula («ancho de
     * pecho») y no sobre el ancho interno de la pieza, porque es la
     * perilla que él puede mover.
     */
    public function mensaje(): string
    {
        $tela = $this->formatearMetros($this->anchoTelaCm);
        $pct  = number_format(abs($this->variacionPct()), 1, ',', '.');

        // Cuando el ancho no viene de ninguna medida editable, se habla
        // directamente del ancho de la pieza.
        $sujeto = $this->medida !== null
            ? '«' . $this->etiquetaMedida() . '»'
            : 'el ancho de ' . $this->piezaNombre;

        $actual = $this->medida !== null ? $this->medidaActualCm : $this->anchoPiezaActualCm;
        $limite = $this->medida !== null ? $this->medidaLimiteCm  : $this->anchoPiezaLimiteCm;

        $actualTxt = $this->formatearCm((float) $actual);
        $limiteTxt = $this->formatearCm((float) $limite);
        $difTxt    = $this->formatearCm($this->diferenciaCm);

        if ($this->tipo === self::TIPO_RIESGO) {
            // Cuando el margen es cero la pieza está justo en el borde:
            // decir «estás a 0,0 cm» suena a error, no a advertencia.
            $preludio = $this->diferenciaCm < 0.05
                ? 'Estás justo en el límite'
                : 'Estás a ' . $difTxt . ' del salto';

            return sprintf(
                '%s: si %s pasa de %s, «%s» deja de caber %d veces por fila '
                . 'en tela de %s y el consumo sube %s%%.',
                $preludio,
                $sujeto,
                $limiteTxt,
                $this->piezaNombre,
                $this->piezasPorFilaActual,
                $tela,
                $pct
            );
        }

        return sprintf(
            'Reduciendo %s %s (de %s a %s), «%s» cabría %d veces por fila en vez de %d '
            . 'en tela de %s y el consumo baja %s%%.',
            $sujeto,
            $difTxt,
            $actualTxt,
            $limiteTxt,
            $this->piezaNombre,
            $this->piezasPorFilaAlternativo,
            $this->piezasPorFilaActual,
            $tela,
            $pct
        );
    }

    /** «ancho_pecho» -> «ancho de pecho» */
    private function etiquetaMedida(): string
    {
        $partes = explode('_', (string) $this->medida);

        if (count($partes) >= 2) {
            $primera = array_shift($partes);

            return $primera . ' de ' . implode(' ', $partes);
        }

        return (string) $this->medida;
    }

    private function formatearCm(float $valor): string
    {
        return number_format($valor, 1, ',', '.') . ' cm';
    }

    private function formatearMetros(float $centimetros): string
    {
        return number_format($centimetros / 100, 2, ',', '.') . ' m';
    }
}
