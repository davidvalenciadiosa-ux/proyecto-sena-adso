<?php

declare(strict_types=1);

namespace Trazo\Motor;

use Trazo\Nucleo\Parametros;

/**
 * Motor de calibración.
 *
 * Es el núcleo del proyecto. Todo el software de costeo del mercado
 * calcula desde el molde teórico y ahí se detiene. TRAZO además captura
 * lo que pasó de verdad en el taller y corrige sus propias estimaciones.
 *
 * ---------------------------------------------------------------------
 * EL FACTOR SE MIDE CONTRA LA BASE, NUNCA CONTRA EL ESTIMADO CALIBRADO
 * ---------------------------------------------------------------------
 *
 *     factor_observado = consumo_real ÷ consumo_estimado_BASE
 *
 * Si se midiera contra el estimado que ya venía calibrado, cada nuevo
 * factor se compondría sobre el anterior y el promedio convergería a
 * 1,0, borrando exactamente lo que el sistema había aprendido. Por eso
 * el esquema guarda base, factor y final por separado.
 *
 * ---------------------------------------------------------------------
 * POR QUÉ NO SE APLICA CON UNA SOLA MUESTRA
 * ---------------------------------------------------------------------
 * Una sola producción no distingue una tendencia de un accidente: un
 * corte mal tendido, un rollo con falla, una talla que se rehízo. Hasta
 * llegar al mínimo de muestras el sistema sigue estimando en crudo y lo
 * dice. Es preferible admitir que todavía no sabe a fingir precisión.
 *
 * ---------------------------------------------------------------------
 * MUESTRAS ATÍPICAS
 * ---------------------------------------------------------------------
 * Una observación fuera del rango aceptable NO se incorpora recortada:
 * se rechaza y se marca. Recortarla en silencio metería un dato falso en
 * el promedio. Casi siempre es un error de digitación —un cero de más—
 * y lo que corresponde es que alguien lo revise, no que el sistema lo
 * disimule.
 */
final class MotorCalibracion
{
    public function __construct(
        private readonly int $muestrasMinimas,
        private readonly float $factorMinAceptable,
        private readonly float $factorMaxAceptable,
    ) {
        if ($this->muestrasMinimas < 1) {
            throw new ExcepcionCosto('El mínimo de muestras tiene que ser al menos 1.');
        }

        if ($this->factorMinAceptable <= 0 || $this->factorMinAceptable >= $this->factorMaxAceptable) {
            throw new ExcepcionCosto('El rango aceptable de factores es inválido.');
        }
    }

    /** Construye el motor con la política definida en config/parametros.php. */
    public static function porDefecto(): self
    {
        return new self(
            Parametros::entero('calibracion_muestras_minimas'),
            Parametros::numero('calibracion_factor_min'),
            Parametros::numero('calibracion_factor_max'),
        );
    }

    /**
     * Factor que arroja una producción terminada.
     *
     * @param float $consumoBase Estimado SIN calibrar, congelado al abrir la producción
     * @param float $consumoReal Metros que el taller reportó haber gastado
     */
    public function factorObservado(float $consumoBase, float $consumoReal): float
    {
        if ($consumoBase <= 0) {
            throw new ExcepcionCosto(
                'No se puede calcular un factor contra un consumo base de cero. '
                . 'La producción no guardó su estimación original.'
            );
        }

        if ($consumoReal <= 0) {
            throw new ExcepcionCosto('El consumo real reportado tiene que ser mayor que cero.');
        }

        return $consumoReal / $consumoBase;
    }

    /** ¿Está esta observación fuera de lo que puede explicarse por variación de taller? */
    public function esAtipica(float $factorObservado): bool
    {
        return $factorObservado < $this->factorMinAceptable
            || $factorObservado > $this->factorMaxAceptable;
    }

    /**
     * Incorpora una observación y devuelve el estado nuevo.
     *
     * @throws ExcepcionCosto si la observación es atípica
     */
    public function incorporar(Calibracion $actual, float $factorObservado): Calibracion
    {
        if ($this->esAtipica($factorObservado)) {
            throw new ExcepcionCosto(sprintf(
                'El factor observado (%.2f) está fuera del rango aceptable [%.2f – %.2f]. '
                . 'Casi siempre es un error al digitar el consumo real. '
                . 'Revísalo y, si el dato es correcto, márcalo como excluido de la calibración.',
                $factorObservado,
                $this->factorMinAceptable,
                $this->factorMaxAceptable
            ));
        }

        $suma     = $actual->sumaFactores + $factorObservado;
        $muestras = $actual->muestras + 1;

        return new Calibracion(
            $suma / $muestras,
            $muestras,
            $suma,
            $actual->factorMin === null ? $factorObservado : min($actual->factorMin, $factorObservado),
            $actual->factorMax === null ? $factorObservado : max($actual->factorMax, $factorObservado),
        );
    }

    /**
     * Reconstruye la calibración desde cero a partir de las observaciones
     * incluidas. Es lo que permite corregir un dato mal digitado sin
     * arrastrar el error para siempre.
     *
     * @param array<int, float> $factoresObservados
     */
    public function recalcular(array $factoresObservados): Calibracion
    {
        $calibracion = Calibracion::vacia();

        foreach ($factoresObservados as $factor) {
            if ($this->esAtipica($factor)) {
                continue; // Las atípicas quedan fuera del promedio.
            }

            $calibracion = $this->incorporar($calibracion, $factor);
        }

        return $calibracion;
    }

    /**
     * Factor que se debe aplicar a las estimaciones futuras.
     *
     * Devuelve 1.0 (sin ajuste) mientras no haya muestras suficientes.
     * El recorte final es una red de seguridad: como toda observación
     * incorporada está dentro del rango, el promedio también lo está.
     */
    public function factorAplicable(Calibracion $calibracion): float
    {
        if ($calibracion->muestras < $this->muestrasMinimas) {
            return 1.0;
        }

        return max(
            $this->factorMinAceptable,
            min($this->factorMaxAceptable, $calibracion->factorAjuste)
        );
    }

    public function estaCalibrado(Calibracion $calibracion): bool
    {
        return $calibracion->muestras >= $this->muestrasMinimas;
    }

    /**
     * Texto que declara el ajuste en la interfaz.
     *
     * El brief lo exige y con razón: si el sistema corrige un número por
     * su cuenta, tiene que decir sobre qué evidencia lo hizo. Devuelve
     * null cuando todavía no hay ajuste que declarar.
     */
    public function descripcion(Calibracion $calibracion): ?string
    {
        if (!$this->estaCalibrado($calibracion)) {
            $faltan = $this->muestrasMinimas - $calibracion->muestras;

            if ($calibracion->muestras === 0) {
                return null;
            }

            return sprintf(
                'Sin ajustar todavía: hay %d producción%s registrada%s y se '
                . 'necesitan %d más para empezar a corregir.',
                $calibracion->muestras,
                $calibracion->muestras === 1 ? '' : 'es',
                $calibracion->muestras === 1 ? '' : 's',
                $faltan
            );
        }

        $desvio = $this->factorAplicable($calibracion) - 1.0;
        $signo  = $desvio >= 0 ? '+' : '−';

        return sprintf(
            'Ajustado con base en %d producciones anteriores (%s%s %%).',
            $calibracion->muestras,
            $signo,
            number_format(abs($desvio) * 100, 1, ',', '.')
        );
    }

    /**
     * Aviso cuando el promedio esconde muestras muy dispares.
     * Devuelve null si el histórico es consistente.
     *
     * IMPORTANTE — cómo hay que leer esto:
     * Una dispersión grande casi nunca significa que se midió mal. En
     * producción significa que las muestras no son comparables entre sí:
     * son dos telas distintas, o dos talleres distintos, o alguien cortó
     * de otra forma. Un promedio con esa dispersión NO hay que ajustarlo,
     * hay que investigarlo: promediar 0,80 y 1,36 para obtener 1,08
     * produce un número que no describe ninguna de las dos producciones.
     *
     * PENDIENTE PARA LA FASE 7: la pantalla no debe limitarse a mostrar
     * este texto. Tiene que enlazar a las producciones concretas de donde
     * salieron el mínimo y el máximo, con su taller y su tela, para que
     * el usuario pueda ver la causa en vez de que se le informe un
     * síntoma. El motor ya conserva cada observación por producción en
     * produccion_consumos, así que el dato está disponible.
     */
    public function avisoDeDispersion(Calibracion $calibracion, float $limite = 0.20): ?string
    {
        $dispersion = $calibracion->dispersion();

        if ($dispersion === null || $calibracion->muestras < 2 || $dispersion <= $limite) {
            return null;
        }

        return sprintf(
            'Estas producciones no son comparables entre sí: una gastó %s veces lo estimado '
            . 'y otra %s. El promedio no describe ninguna de las dos. Antes de ajustar nada, '
            . 'revisa si fueron el mismo taller y la misma tela.',
            number_format((float) $calibracion->factorMin, 2, ',', '.'),
            number_format((float) $calibracion->factorMax, 2, ',', '.')
        );
    }
}
