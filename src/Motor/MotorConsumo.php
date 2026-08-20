<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Motor de consumo de tela.
 *
 * ---------------------------------------------------------------------
 * QUÉ CALCULA
 * ---------------------------------------------------------------------
 * Cuántos metros de cada tela se necesitan para producir un lote de N
 * prendas de una talla determinada.
 *
 * ---------------------------------------------------------------------
 * ÁMBITO DEL TRAZO: POR TALLA DENTRO DEL LOTE
 * ---------------------------------------------------------------------
 * Las piezas se anidan a lo largo del rollo entre todas las prendas de
 * la misma talla, no prenda por prenda. La diferencia no es un detalle:
 *
 *   - Prenda por prenda: si en el ancho caben 2 delanteros pero la
 *     prenda solo tiene 1, ceil(1/2) y ceil(1/1) valen ambos 1 y el
 *     espacio sobrante se pierde. El consumo se dispara más del doble.
 *   - Por talla dentro del lote: el delantero de la prenda 1 y el de la
 *     prenda 2 comparten fila, que es lo que ocurre en un tendido real.
 *
 * Además, con el trazo prenda por prenda el aviso de umbral NUNCA se
 * dispararía en las piezas de cuerpo, porque el consumo sería idéntico
 * antes y después del salto.
 *
 * Sesgo conocido y asumido: agrupar por talla estima algo por encima de
 * un tendido real que mezcla tallas en el mismo trazo. Se prefiere
 * quedar largo antes que corto: recomprar tela de otro lote es el
 * problema que este sistema existe para evitar.
 *
 * ---------------------------------------------------------------------
 * ALGORITMO
 * ---------------------------------------------------------------------
 * Para cada rol de tela, y dentro de él para cada tipo de pieza:
 *
 *     ancho_util      = ancho_tela − orillo
 *     piezas_por_fila = ancho_util ÷ ancho_pieza        (división entera)
 *     total_piezas    = cantidad_por_prenda × unidades
 *     filas           = ⌈total_piezas ÷ piezas_por_fila⌉
 *     largo           = filas × alto_pieza
 *
 * Y sobre la suma de todas las piezas del rol:
 *
 *     metros_brutos = (Σ largo ÷ 100) ÷ eficiencia_corte
 *     metros_base   = metros_brutos × (1 + merma_pct ÷ 100)
 *     metros_final  = metros_base × factor_calibracion
 *
 * Toda la aritmética de encaje se hace en milímetros ENTEROS. Con
 * flotantes, floor(91.8 ÷ 15.3) devuelve 5 cuando caben 6.
 */
final class MotorConsumo
{
    /** @param array<int, Pieza> $piezas */
    public function __construct(private readonly array $piezas)
    {
        if ($this->piezas === []) {
            throw new ExcepcionConsumo('El motor necesita al menos una pieza para calcular.');
        }
    }

    /**
     * Construye el motor desde la definición de catálogo de un tipo de
     * prenda y un juego de medidas ya escalado a la talla.
     *
     * @param array<string, mixed> $definicionPiezas Contenido de tipos_prenda.piezas
     * @param array<string, float> $medidas
     */
    public static function desdeDefinicion(array $definicionPiezas, array $medidas): self
    {
        return new self(Pieza::listaDesdeDefinicion($definicionPiezas, $medidas));
    }

    /** @return array<int, Pieza> */
    public function piezas(): array
    {
        return $this->piezas;
    }

    /** Roles de tela que usa esta prenda. @return array<int, string> */
    public function roles(): array
    {
        return array_values(array_unique(array_map(
            static fn (Pieza $p): string => $p->rolTela,
            $this->piezas
        )));
    }

    /**
     * Calcula el consumo de un lote de una talla.
     *
     * @param array<string, ParametrosTrazo> $parametrosPorRol rol => condiciones del tendido
     */
    public function calcular(
        array $parametrosPorRol,
        int $unidades,
        string $talla = '',
        bool $analizarUmbrales = true,
    ): ResultadoConsumo {
        if ($unidades < 1) {
            throw new ExcepcionConsumo('El lote debe tener al menos una unidad.');
        }

        $telas = [];

        foreach ($this->roles() as $rol) {
            if (!isset($parametrosPorRol[$rol])) {
                throw new ExcepcionConsumo(
                    "La prenda tiene piezas con el rol de tela «{$rol}» pero no se indicó "
                    . 'qué tela cumple ese rol.'
                );
            }

            $telas[$rol] = $this->trazarRol(
                $rol,
                $parametrosPorRol[$rol],
                $unidades,
                $analizarUmbrales
            );
        }

        return new ResultadoConsumo($talla, $unidades, $telas);
    }

    // -----------------------------------------------------------------
    // Trazo de un rol de tela
    // -----------------------------------------------------------------

    private function trazarRol(
        string $rol,
        ParametrosTrazo $parametros,
        int $unidades,
        bool $analizarUmbrales,
    ): TrazoTela {
        $piezasDelRol = $this->piezasDelRol($rol);
        $resultados   = [];
        $largoTotalMm = 0;

        foreach ($piezasDelRol as $pieza) {
            $trazo = $this->trazarPieza($pieza, $parametros, $unidades);
            $resultados[]  = $trazo;
            $largoTotalMm += $trazo->largoMm;
        }

        $metros = $this->convertirAMetros($largoTotalMm, $parametros);

        $avisos = $analizarUmbrales
            ? $this->analizarUmbrales($rol, $piezasDelRol, $parametros, $unidades, $metros['base'])
            : [];

        return new TrazoTela(
            $rol,
            $parametros,
            $unidades,
            $resultados,
            $largoTotalMm,
            $metros['geometricos'],
            $metros['brutos'],
            $metros['base'],
            $metros['final'],
            $avisos,
        );
    }

    /**
     * El cálculo de encaje de una sola pieza. Es el corazón del motor.
     */
    private function trazarPieza(Pieza $pieza, ParametrosTrazo $parametros, int $unidades): TrazoPieza
    {
        $anchoUtilMm  = $parametros->anchoUtilMm();
        $anchoPiezaMm = $pieza->anchoMm();

        // División ENTERA, nunca floor() sobre flotantes.
        $piezasPorFila = intdiv($anchoUtilMm, $anchoPiezaMm);

        if ($piezasPorFila === 0) {
            throw new ExcepcionConsumo(sprintf(
                'La pieza «%s» mide %s cm de ancho y no cabe en una tela de %s cm '
                . '(quedan %s cm útiles después del orillo). Reduce la medida o elige una tela más ancha.',
                $pieza->nombre,
                rtrim(rtrim(number_format($pieza->anchoCm, 1, '.', ''), '0'), '.'),
                rtrim(rtrim(number_format($parametros->anchoTelaCm, 1, '.', ''), '0'), '.'),
                rtrim(rtrim(number_format($parametros->anchoUtilCm(), 1, '.', ''), '0'), '.'),
            ));
        }

        $cantidadTotal = $pieza->cantidadTotal($unidades);

        // Techo con aritmética entera: ⌈a/b⌉ = (a + b − 1) div b
        $filas = intdiv($cantidadTotal + $piezasPorFila - 1, $piezasPorFila);

        return new TrazoPieza(
            $pieza->clave,
            $pieza->nombre,
            $pieza->anchoCm,
            $pieza->altoCm,
            $pieza->cantidadPorPrenda,
            $cantidadTotal,
            $piezasPorFila,
            $filas,
            $filas * $pieza->altoMm(),
        );
    }

    /**
     * @return array{geometricos: float, brutos: float, base: float, final: float}
     */
    private function convertirAMetros(int $largoTotalMm, ParametrosTrazo $parametros): array
    {
        $geometricos = $largoTotalMm / 1000;
        $brutos      = $geometricos / $parametros->eficienciaCorte;
        $base        = $brutos * (1 + $parametros->mermaPct / 100);
        $final       = $base * $parametros->factorCalibracion;

        return [
            'geometricos' => $geometricos,
            'brutos'      => $brutos,
            'base'        => $base,
            'final'       => $final,
        ];
    }

    /** @return array<int, Pieza> */
    private function piezasDelRol(string $rol): array
    {
        return array_values(array_filter(
            $this->piezas,
            static fn (Pieza $p): bool => $p->rolTela === $rol
        ));
    }

    /**
     * Localiza TODOS los umbrales que una medida atraviesa dentro de un
     * rango, sin necesidad de evaluarla valor por valor.
     *
     * Es lo que permite que el configurador dibuje marcas fijas sobre el
     * riel del control, en la posición exacta donde cada pieza deja de
     * caber. La diferencia con avisoDeUmbral() es de naturaleza, no de
     * grado:
     *
     *   avisoDeUmbral()     responde «¿estás cerca de un borde?»
     *   umbralesDeMedida()  responde «¿dónde están los bordes?»
     *
     * Lo segundo se puede mostrar ANTES de que el usuario se acerque, y
     * por eso se lee como información y no como error. Un mensaje que
     * aparece de golpe se interpreta como que algo se rompió; una marca
     * en el riel se interpreta como que ahí hay algo que saber.
     *
     * No se calcula probando milímetro a milímetro. Los umbrales son
     * exactos: para que quepan k piezas por fila, la más ancha posible
     * mide  ancho_util ÷ k  (división entera). Un milímetro más y solo
     * caben k−1. Basta recorrer los valores de k del rango.
     *
     * @param array<string, ParametrosTrazo> $parametrosPorRol
     * @return array<int, array{
     *     pieza_clave: string, pieza_nombre: string, rol: string,
     *     medida_cm: float, ancho_pieza_cm: float,
     *     piezas_antes: int, piezas_despues: int
     * }>
     */
    public function umbralesDeMedida(
        string $medida,
        array $parametrosPorRol,
        float $minCm,
        float $maxCm,
    ): array {
        if ($maxCm <= $minCm) {
            return [];
        }

        $umbrales = [];

        foreach ($this->piezas as $pieza) {
            // Solo interesan las piezas cuyo ancho depende de esta medida:
            // el alto no cambia cuántas caben a lo ancho del rollo.
            if ($pieza->medidaAncho !== $medida || abs($pieza->factorAncho) < 1e-9) {
                continue;
            }

            if (!isset($parametrosPorRol[$pieza->rolTela])) {
                continue;
            }

            $parametros  = $parametrosPorRol[$pieza->rolTela];
            $anchoUtilMm = $parametros->anchoUtilMm();

            // Ancho de la pieza en los dos extremos del rango. Si el
            // factor fuera negativo el orden se invierte, así que se
            // ordenan explícitamente.
            $anchoEnMin = Pieza::aMilimetros($minCm * $pieza->factorAncho + $pieza->holguraAnchoCm);
            $anchoEnMax = Pieza::aMilimetros($maxCm * $pieza->factorAncho + $pieza->holguraAnchoCm);

            $anchoBajoMm = min($anchoEnMin, $anchoEnMax);
            $anchoAltoMm = max($anchoEnMin, $anchoEnMax);

            if ($anchoBajoMm < 1) {
                $anchoBajoMm = 1;
            }

            if ($anchoAltoMm < 1) {
                continue; // La pieza no tiene ancho positivo en todo el rango.
            }

            // Cuántas piezas caben en cada extremo.
            $kMaximo = intdiv($anchoUtilMm, $anchoBajoMm);   // pieza angosta -> caben más
            $kMinimo = intdiv($anchoUtilMm, $anchoAltoMm);   // pieza ancha   -> caben menos

            if ($kMaximo < 1) {
                continue; // Ni siquiera en el extremo angosto cabe.
            }

            // Un umbral por cada k que se cruza dentro del rango.
            for ($k = max(1, $kMinimo + 1); $k <= $kMaximo; $k++) {
                $anchoLimiteMm = intdiv($anchoUtilMm, $k);

                if ($anchoLimiteMm < $anchoBajoMm || $anchoLimiteMm > $anchoAltoMm) {
                    continue;
                }

                $anchoLimiteCm = $anchoLimiteMm / 10;
                $medidaLimite  = $pieza->medidaParaAnchoCm($anchoLimiteCm);

                if ($medidaLimite === null || $medidaLimite < $minCm || $medidaLimite > $maxCm) {
                    continue;
                }

                $umbrales[] = [
                    'pieza_clave'    => $pieza->clave,
                    'pieza_nombre'   => $pieza->nombre,
                    'rol'            => $pieza->rolTela,
                    'medida_cm'      => round($medidaLimite, 2),
                    'ancho_pieza_cm' => $anchoLimiteCm,
                    'piezas_antes'   => $k,
                    'piezas_despues' => intdiv($anchoUtilMm, $anchoLimiteMm + 1),
                ];
            }
        }

        usort(
            $umbrales,
            static fn (array $a, array $b): int => $a['medida_cm'] <=> $b['medida_cm']
        );

        return $umbrales;
    }

    /**
     * Cuántas piezas por fila caben de cada pieza que depende de una
     * medida. Sirve para etiquetar el tramo en que está el control.
     *
     * @param array<string, ParametrosTrazo> $parametrosPorRol
     * @return array<string, int> clave de pieza => piezas por fila
     */
    public function piezasPorFilaDe(string $medida, array $parametrosPorRol): array
    {
        $resultado = [];

        foreach ($this->piezas as $pieza) {
            if ($pieza->medidaAncho !== $medida || !isset($parametrosPorRol[$pieza->rolTela])) {
                continue;
            }

            $anchoMm = $pieza->anchoMm();

            if ($anchoMm > 0) {
                $resultado[$pieza->clave] = intdiv(
                    $parametrosPorRol[$pieza->rolTela]->anchoUtilMm(),
                    $anchoMm
                );
            }
        }

        return $resultado;
    }

    // -----------------------------------------------------------------
    // Análisis de umbral
    // -----------------------------------------------------------------

    /**
     * Busca las piezas que están cerca de un salto de consumo.
     *
     * Se miran las dos direcciones, porque las dos le sirven al usuario:
     *
     *   RIESGO  la pieza está a punto de dejar de caber tantas veces por
     *           fila. Ensancharla un milímetro más dispara el consumo.
     *   AHORRO  cediendo unos pocos centímetros cabría una vez más por
     *           fila. Es dinero sobre la mesa.
     *
     * El porcentaje de cada aviso se obtiene REEJECUTANDO el trazo del
     * rol con la hipótesis, no de una fórmula aproximada.
     *
     * @param array<int, Pieza> $piezasDelRol
     * @return array<int, AvisoUmbral>
     */
    private function analizarUmbrales(
        string $rol,
        array $piezasDelRol,
        ParametrosTrazo $parametros,
        int $unidades,
        float $metrosBaseActual,
    ): array {
        $avisos       = [];
        $anchoUtilMm  = $parametros->anchoUtilMm();
        $proximidadMm = Pieza::aMilimetros($parametros->umbralProximidadCm);

        foreach ($piezasDelRol as $indice => $pieza) {
            $anchoMm = $pieza->anchoMm();
            $k       = intdiv($anchoUtilMm, $anchoMm);

            if ($k === 0) {
                continue; // No cabe: ya lo reportó trazarPieza() como error.
            }

            // --- RIESGO: ¿cuánto puede crecer antes de perder una pieza por fila?
            // El ancho máximo que todavía permite k por fila.
            if ($k >= 2) {
                $anchoMaxMm = intdiv($anchoUtilMm, $k);
                $margenMm   = $anchoMaxMm - $anchoMm;

                if ($margenMm >= 0 && $margenMm <= $proximidadMm) {
                    $aviso = $this->construirAviso(
                        AvisoUmbral::TIPO_RIESGO,
                        $rol,
                        $pieza,
                        $indice,
                        $piezasDelRol,
                        $parametros,
                        $unidades,
                        $metrosBaseActual,
                        $anchoMaxMm + 1,   // un milímetro más allá del límite
                        $anchoMaxMm,
                        $margenMm,
                        $k,
                    );

                    if ($aviso !== null) {
                        $avisos[] = $aviso;
                    }
                }
            }

            // --- AHORRO: ¿cuánto habría que ceder para ganar una pieza por fila?
            $anchoParaUnaMas = intdiv($anchoUtilMm, $k + 1);

            if ($anchoParaUnaMas >= 1 && $anchoParaUnaMas < $anchoMm) {
                $cesionMm = $anchoMm - $anchoParaUnaMas;

                if ($cesionMm <= $proximidadMm) {
                    $aviso = $this->construirAviso(
                        AvisoUmbral::TIPO_AHORRO,
                        $rol,
                        $pieza,
                        $indice,
                        $piezasDelRol,
                        $parametros,
                        $unidades,
                        $metrosBaseActual,
                        $anchoParaUnaMas,
                        $anchoParaUnaMas,
                        $cesionMm,
                        $k,
                    );

                    if ($aviso !== null) {
                        $avisos[] = $aviso;
                    }
                }
            }
        }

        return $avisos;
    }

    /**
     * Evalúa una hipótesis de ancho y arma el aviso con la variación real.
     *
     * @param array<int, Pieza> $piezasDelRol
     */
    private function construirAviso(
        string $tipo,
        string $rol,
        Pieza $pieza,
        int $indice,
        array $piezasDelRol,
        ParametrosTrazo $parametros,
        int $unidades,
        float $metrosBaseActual,
        int $anchoHipotesisMm,
        int $anchoLimiteMm,
        int $diferenciaMm,
        int $piezasPorFilaActual,
    ): ?AvisoUmbral {
        $hipotesis = $piezasDelRol;
        $hipotesis[$indice] = $pieza->conAnchoCm($anchoHipotesisMm / 10);

        $metrosHipotesis = $this->metrosBaseDeHipotesis($hipotesis, $parametros, $unidades);

        if ($metrosHipotesis === null || $metrosBaseActual <= 0) {
            return null;
        }

        $variacion = ($metrosHipotesis / $metrosBaseActual) - 1;

        // Si la hipótesis no mueve el consumo, no hay nada que avisar.
        if (abs($variacion) < 0.0001) {
            return null;
        }

        $piezasPorFilaAlternativo = intdiv($parametros->anchoUtilMm(), $anchoHipotesisMm);

        $anchoLimiteCm = $anchoLimiteMm / 10;

        return new AvisoUmbral(
            $tipo,
            $rol,
            $pieza->clave,
            $pieza->nombre,
            $parametros->anchoTelaCm,
            $piezasPorFilaActual,
            $piezasPorFilaAlternativo,
            $pieza->anchoCm,
            $anchoLimiteCm,
            $diferenciaMm / 10,
            $variacion,
            $pieza->medidaAncho,
            $pieza->medidaAncho !== null ? $pieza->medidaParaAnchoCm($pieza->anchoCm) : null,
            $pieza->medidaAncho !== null ? $pieza->medidaParaAnchoCm($anchoLimiteCm) : null,
        );
    }

    /**
     * Metros base de un conjunto hipotético de piezas.
     * Devuelve null si en la hipótesis alguna pieza deja de caber.
     *
     * @param array<int, Pieza> $piezas
     */
    private function metrosBaseDeHipotesis(array $piezas, ParametrosTrazo $parametros, int $unidades): ?float
    {
        $largoTotalMm = 0;

        foreach ($piezas as $pieza) {
            try {
                $largoTotalMm += $this->trazarPieza($pieza, $parametros, $unidades)->largoMm;
            } catch (ExcepcionConsumo) {
                return null;
            }
        }

        return $this->convertirAMetros($largoTotalMm, $parametros)['base'];
    }
}
