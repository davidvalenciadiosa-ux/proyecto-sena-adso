<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Motor de costos.
 *
 * ---------------------------------------------------------------------
 * PRECIO DE VENTA: MARGEN, NO MARKUP
 * ---------------------------------------------------------------------
 *
 *     precio = costo ÷ (1 − margen)
 *
 * Es margen sobre PRECIO DE VENTA, que es como piensa el usuario: «de
 * cada $100 que me entran, ¿cuánto me queda?».
 *
 * No se ofrece la alternativa (markup, costo × (1 + m)) a propósito. Un
 * markup del 40 % suena a 40 % de ganancia y en realidad deja 28,6 %.
 * Ese malentendido es justamente el que hace que una marca venda por
 * debajo de lo que cree, que es el problema que este sistema existe para
 * resolver: reproducirlo en la salida sería absurdo. Y dar dos números
 * con dos rótulos técnicos obliga al usuario a una decisión que no está
 * en condiciones de tomar.
 *
 * ---------------------------------------------------------------------
 * QUÉ VARÍA ENTRE TALLAS
 * ---------------------------------------------------------------------
 * Solo la tela. Los insumos por unidad, los costos fijos prorrateados y
 * los procesos son iguales en todas las tallas: el taller cobra lo mismo
 * por confeccionar una S que una XL.
 *
 * ---------------------------------------------------------------------
 * REDONDEO
 * ---------------------------------------------------------------------
 * Todo se calcula sin redondear y se redondea solo al presentar. Si se
 * redondeara en cada paso, la suma de los costos por talla dejaría de
 * dar la inversión total y el usuario vería dos números que se
 * contradicen. ResultadoCosto::cuadra() lo verifica.
 */
final class MotorCostos
{
    /**
     * @param array<int, InsumoCosteable> $insumos
     * @param array<int, Proceso>         $procesos
     */
    public function __construct(
        private readonly array $insumos,
        private readonly array $procesos,
        private readonly float $margenObjetivoPct,
    ) {
        if ($this->margenObjetivoPct < 0 || $this->margenObjetivoPct >= 100) {
            throw new ExcepcionCosto(
                'El margen objetivo debe estar entre 0 % y 99,99 %. Recibido: '
                . $this->margenObjetivoPct . ' %. Un margen del 100 % implicaría un precio infinito.'
            );
        }
    }

    /**
     * Precio de venta que deja el margen objetivo sobre el precio.
     */
    public function precioSugerido(float $costoUnitario): float
    {
        return $costoUnitario / (1 - $this->margenObjetivoPct / 100);
    }

    /**
     * Costea un lote completo.
     *
     * @param array<string, mixed>                $definicionPiezas Contenido de tipos_prenda.piezas
     * @param array<string, array<string, float>> $medidasPorTalla  talla => medidas escaladas
     * @param array<string, int>                  $curvaTallas      talla => unidades
     * @param array<string, ParametrosTrazo>      $parametrosPorRol rol  => condiciones del tendido
     */
    public function calcular(
        array $definicionPiezas,
        array $medidasPorTalla,
        array $curvaTallas,
        array $parametrosPorRol,
    ): ResultadoCosto {
        $curvaTallas = array_filter($curvaTallas, static fn (int $c): bool => $c > 0);

        if ($curvaTallas === []) {
            throw new ExcepcionCosto('La curva de tallas no tiene ninguna unidad.');
        }

        $unidadesTotales = array_sum($curvaTallas);

        // --- 1. Consumo de tela, talla por talla -----------------------
        $metrosPorTallaYRol = [];
        $metrosPorRol       = [];

        foreach ($curvaTallas as $talla => $cantidad) {
            if (!isset($medidasPorTalla[$talla])) {
                throw new ExcepcionCosto("No hay medidas para la talla «{$talla}».");
            }

            $motor = MotorConsumo::desdeDefinicion($definicionPiezas, $medidasPorTalla[$talla]);

            // No se analizan umbrales aquí: el costeo solo necesita los
            // metros. Los avisos son cosa del configurador (fase 4).
            $consumo = $motor->calcular($parametrosPorRol, $cantidad, (string) $talla, false);

            foreach ($consumo->roles() as $rol) {
                $metros = $consumo->tela($rol)->metrosFinal;
                $metrosPorTallaYRol[$talla][$rol] = $metros;
                $metrosPorRol[$rol] = ($metrosPorRol[$rol] ?? 0.0) + $metros;
            }
        }

        // --- 2. Costo de las telas -------------------------------------
        $costoTelaPorTalla = [];
        $desgloseTelas     = [];
        $kilosPorRol       = [];
        $telas             = $this->telasPorRol();

        // Un rol sin tela asignada daría costo de tela cero sin avisar,
        // que es la clase de error que nadie detecta hasta que llega la
        // factura del proveedor.
        foreach (array_keys($metrosPorRol) as $rol) {
            if (!isset($telas[$rol])) {
                throw new ExcepcionCosto(
                    "La prenda usa tela con el rol «{$rol}» pero no se indicó qué insumo la surte. "
                    . 'Sin eso, esa tela saldría gratis en el costeo.'
                );
            }
        }

        foreach ($telas as $rol => $insumo) {
            if (!isset($metrosPorRol[$rol])) {
                continue; // Se declaró una tela para un rol que la prenda no usa.
            }

            foreach ($metrosPorTallaYRol as $talla => $porRol) {
                $metros = $porRol[$rol] ?? 0.0;
                $costo  = $this->costoDeTela($insumo, $metros);

                $costoTelaPorTalla[$talla][$rol] = $costo['costo'] / $curvaTallas[$talla];
            }

            $totalRol = $this->costoDeTela($insumo, $metrosPorRol[$rol]);

            if ($insumo->unidadVenta === InsumoCosteable::VENTA_KILO) {
                $kilosPorRol[$rol] = $insumo->metrosAKilos($metrosPorRol[$rol]);
            }

            $desgloseTelas[] = new CostoInsumo(
                $insumo->nombre,
                $insumo->tipoCobro,
                $totalRol['costo'],
                $totalRol['costo'] / $unidadesTotales,
                $totalRol['cantidad'],
                $totalRol['unidad'],
                $totalRol['explicacion'],
                precioEsEstimado: $insumo->precioEsEstimado,
            );
        }

        // --- 3. Costo de los demás insumos -----------------------------
        // Dependen del tamaño del lote, no de la talla: cada prenda
        // carga la misma parte, sea S o XL.
        $desgloseInsumos      = $desgloseTelas;
        $costoInsumosUnitario = 0.0;

        foreach ($this->insumos as $insumo) {
            if ($insumo->esTela()) {
                continue;
            }

            $costo = $this->costoDeInsumo($insumo, $unidadesTotales);
            $desgloseInsumos[]     = $costo;
            $costoInsumosUnitario += $costo->costoUnitario;
        }

        // --- 4. Procesos ------------------------------------------------
        $costoProcesosUnitario = 0.0;

        foreach ($this->procesos as $proceso) {
            $costoProcesosUnitario += $proceso->costoUnitario;
        }

        // --- 5. Costo por talla y totales --------------------------------
        $tallas         = [];
        $inversionTotal = 0.0;
        $ingresoTotal   = 0.0;

        foreach ($curvaTallas as $talla => $cantidad) {
            $costoTelaUnitario = array_sum($costoTelaPorTalla[$talla] ?? []);

            $costoUnitario = $costoTelaUnitario + $costoInsumosUnitario + $costoProcesosUnitario;
            $precio        = $this->precioSugerido($costoUnitario);

            $tallas[$talla] = new CostoTalla(
                (string) $talla,
                $cantidad,
                $metrosPorTallaYRol[$talla] ?? [],
                $costoTelaPorTalla[$talla] ?? [],
                $costoTelaUnitario,
                $costoInsumosUnitario,
                $costoProcesosUnitario,
                $costoUnitario,
                $precio,
            );

            $inversionTotal += $costoUnitario * $cantidad;
            $ingresoTotal   += $precio * $cantidad;
        }

        $costoPromedio = $inversionTotal / $unidadesTotales;

        return new ResultadoCosto(
            $tallas,
            $desgloseInsumos,
            $this->procesos,
            $unidadesTotales,
            $inversionTotal,
            $costoPromedio,
            $ingresoTotal / $unidadesTotales,
            $this->margenObjetivoPct,
            $metrosPorRol,
            $kilosPorRol,
        );
    }

    /**
     * Curva de escala: cuánto costaría cada prenda con otros tamaños de lote.
     *
     * Cada punto REEJECUTA el motor de consumo, no solo el reparto de
     * costos fijos. Es lo que hace que la curva sea interesante: al haber
     * más piezas, se anidan mejor a lo ancho del rollo y el consumo por
     * prenda también baja.
     *
     * @param array<string, mixed>                $definicionPiezas
     * @param array<string, array<string, float>> $medidasPorTalla
     * @param array<string, int>                  $curvaTallas
     * @param array<string, ParametrosTrazo>      $parametrosPorRol
     * @param array<int, int>|null                $unidadesObjetivo
     * @return array<int, PuntoEscala>
     */
    public function curvaDeEscala(
        array $definicionPiezas,
        array $medidasPorTalla,
        array $curvaTallas,
        array $parametrosPorRol,
        ?array $unidadesObjetivo = null,
        bool $extendida = false,
    ): array {
        $curvaTallas = array_filter($curvaTallas, static fn (int $c): bool => $c > 0);
        $loteActual  = (int) array_sum($curvaTallas);

        $objetivos = $unidadesObjetivo ?? self::objetivosRelativos($loteActual, $extendida);

        // El lote configurado siempre aparece, para que el usuario tenga
        // una referencia propia y no solo cifras redondas ajenas.
        $objetivos[] = $loteActual;
        $objetivos   = array_values(array_unique(array_map('intval', $objetivos)));
        sort($objetivos);

        $puntos = [];

        foreach ($objetivos as $n) {
            if ($n < 1) {
                continue;
            }

            $curvaEscalada = $n === $loteActual
                ? $curvaTallas
                : $this->reescalarCurva($curvaTallas, $n);

            if (array_sum($curvaEscalada) < 1) {
                continue;
            }

            $resultado = $this->calcular(
                $definicionPiezas,
                $medidasPorTalla,
                $curvaEscalada,
                $parametrosPorRol
            );

            $metrosPorUnidad = [];
            foreach ($resultado->metrosPorRol as $rol => $metros) {
                $metrosPorUnidad[$rol] = $metros / $resultado->unidadesTotales;
            }

            $puntos[] = new PuntoEscala(
                $resultado->unidadesTotales,
                $resultado->costoPromedioPonderado,
                $resultado->precioSugeridoPromedio,
                $resultado->inversionTotal,
                $metrosPorUnidad,
                $n === $loteActual,
            );
        }

        return $puntos;
    }

    /**
     * Puntos de la curva, relativos al lote que el usuario produce hoy.
     *
     * Mostrarle a alguien que hace 30 unidades el costo a 200 es
     * enseñarle un ahorro que no puede tomar: para llegar ahí necesita
     * capital, bodega y demanda que no tiene. El objetivo de la curva es
     * que decida mejor su PRÓXIMA producción, no que se sienta pequeño.
     * Por eso se llega hasta el triple de lo que hace hoy, y más lejos
     * solo si lo pide.
     *
     * Las cifras se redondean a números que una persona diría en voz
     * alta —25, 50, 100— porque «un lote de 63 unidades» no es una
     * decisión que nadie tome.
     *
     * @return array<int, int>
     */
    private static function objetivosRelativos(int $loteActual, bool $extendida): array
    {
        $multiplos = \Trazo\Nucleo\Parametros::obtener(
            $extendida ? 'curva_escala_multiplos_extendida' : 'curva_escala_multiplos'
        );

        $objetivos = [];

        foreach ($multiplos as $multiplo) {
            $objetivo = self::redondearACifraDecible((int) round($loteActual * (float) $multiplo));

            if ($objetivo >= 1) {
                $objetivos[] = $objetivo;
            }
        }

        return $objetivos;
    }

    /** Redondea a una cantidad que alguien diría al pedir una producción. */
    private static function redondearACifraDecible(int $unidades): int
    {
        if ($unidades <= 10) {
            return max(1, $unidades);
        }

        $paso = match (true) {
            $unidades < 50   => 5,
            $unidades < 200  => 10,
            $unidades < 1000 => 25,
            default          => 100,
        };

        return (int) (round($unidades / $paso) * $paso);
    }

    // -----------------------------------------------------------------
    // Fórmulas de cobro
    // -----------------------------------------------------------------

    /**
     * Costo de una cantidad de metros de tela.
     *
     * La tela se CONSUME en metros pero puede COMPRARSE por kilo, que es
     * lo habitual en el punto en Medellín. La conversión usa el ancho del
     * rollo y el gramaje.
     *
     * @return array{costo: float, cantidad: float, unidad: string, explicacion: string}
     */
    private function costoDeTela(InsumoCosteable $insumo, float $metros): array
    {
        if ($insumo->unidadVenta === InsumoCosteable::VENTA_KILO) {
            $kilos = $insumo->metrosAKilos($metros);

            return [
                'costo'       => $insumo->precio * $kilos,
                'cantidad'    => $kilos,
                'unidad'      => 'kg',
                'explicacion' => sprintf(
                    '%s m de tela pesan %s kg (ancho %s cm, %s g/m²) a %s por kilo.',
                    $this->num($metros, 2),
                    $this->num($kilos, 2),
                    $this->num((float) $insumo->anchoTelaCm, 0),
                    $this->num((float) $insumo->gramajeGM2, 0),
                    $this->dinero($insumo->precio)
                ),
            ];
        }

        return [
            'costo'       => $insumo->precio * $metros,
            'cantidad'    => $metros,
            'unidad'      => 'm',
            'explicacion' => sprintf(
                '%s m a %s por metro.',
                $this->num($metros, 2),
                $this->dinero($insumo->precio)
            ),
        ];
    }

    /**
     * Costo de un insumo que no es tela, para todo el lote.
     *
     * CORRECCIÓN IMPORTANTE respecto de la especificación original: la
     * comparación con el mínimo de compra, y la multiplicación del precio
     * unitario, se hacen sobre  unidades × cantidad_por_prenda,  no sobre
     * las unidades del lote.
     *
     * Ejemplo real: marquilla a $400, mínimo 100, DOS por prenda, lote de
     * 10. La fórmula original compara 10 < 100 y cobra (400 × 100) ÷ 10.
     * Pero si cada prenda lleva dos, se necesitan 20 marquillas, no 10.
     * Ignorar la cantidad por prenda subestima el costo de todo insumo
     * que se use más de una vez, que son casi todos: marquillas,
     * estampados, botones, ojaletes.
     */
    private function costoDeInsumo(InsumoCosteable $insumo, int $unidades): CostoInsumo
    {
        $necesarias = $unidades * $insumo->cantidadPorUnidad;

        switch ($insumo->tipoCobro) {

            case InsumoCosteable::COBRO_POR_UNIDAD:
                $costoLote = $insumo->precio * $necesarias;

                return new CostoInsumo(
                    $insumo->nombre,
                    $insumo->tipoCobro,
                    $costoLote,
                    $costoLote / $unidades,
                    $necesarias,
                    'und',
                    sprintf(
                        '%s und (%s por prenda × %d prendas) a %s c/u.',
                        $this->num($necesarias, 0),
                        $this->num($insumo->cantidadPorUnidad, 2),
                        $unidades,
                        $this->dinero($insumo->precio)
                    ),
                    precioEsEstimado: $insumo->precioEsEstimado,
                );

            case InsumoCosteable::COBRO_CON_MINIMO:
                $minimo    = (int) $insumo->minimoCompra;
                $compradas = max($necesarias, (float) $minimo);
                $costoLote = $insumo->precio * $compradas;
                $sobran    = $compradas > $necesarias;

                return new CostoInsumo(
                    $insumo->nombre,
                    $insumo->tipoCobro,
                    $costoLote,
                    $costoLote / $unidades,
                    $compradas,
                    'und',
                    $sobran
                        ? sprintf(
                            'Se necesitan %s und pero el proveedor exige comprar %d. '
                            . 'Sobran %s und que igual hay que pagar.',
                            $this->num($necesarias, 0),
                            $minimo,
                            $this->num($compradas - $necesarias, 0)
                        )
                        : sprintf(
                            '%s und (%s por prenda × %d prendas) a %s c/u. Supera el mínimo de %d.',
                            $this->num($necesarias, 0),
                            $this->num($insumo->cantidadPorUnidad, 2),
                            $unidades,
                            $this->dinero($insumo->precio),
                            $minimo
                        ),
                    $sobran,
                    $insumo->precioEsEstimado,
                );

            case InsumoCosteable::COBRO_MONTAJE_MAS_UNIDAD:
                $montaje   = (float) $insumo->costoMontaje;
                $costoLote = $montaje + ($insumo->precio * $necesarias);

                return new CostoInsumo(
                    $insumo->nombre,
                    $insumo->tipoCobro,
                    $costoLote,
                    $costoLote / $unidades,
                    $necesarias,
                    'und',
                    sprintf(
                        'Montaje de %s (una sola vez por lote) más %s und a %s c/u. '
                        . 'El montaje solo pesa %s por prenda.',
                        $this->dinero($montaje),
                        $this->num($necesarias, 0),
                        $this->dinero($insumo->precio),
                        $this->dinero($montaje / $unidades)
                    ),
                    precioEsEstimado: $insumo->precioEsEstimado,
                );

            case InsumoCosteable::COBRO_POR_LOTE:
                return new CostoInsumo(
                    $insumo->nombre,
                    $insumo->tipoCobro,
                    $insumo->precio,
                    $insumo->precio / $unidades,
                    1.0,
                    'lote',
                    sprintf(
                        '%s por lote, repartidos entre %d prendas.',
                        $this->dinero($insumo->precio),
                        $unidades
                    ),
                    precioEsEstimado: $insumo->precioEsEstimado,
                );

            case InsumoCosteable::COBRO_POR_METRO:
                // Insumo que se mide en metros pero cuyo consumo NO sale
                // del trazo: cinta de refuerzo, elástico, cordón. Los
                // metros los declara la referencia, no la geometría.
                $metros = $necesarias;

                if ($insumo->unidadVenta === InsumoCosteable::VENTA_KILO) {
                    $kilos     = $insumo->metrosAKilos($metros);
                    $costoLote = $insumo->precio * $kilos;
                    $cantidad  = $kilos;
                    $unidad    = 'kg';
                } else {
                    $costoLote = $insumo->precio * $metros;
                    $cantidad  = $metros;
                    $unidad    = 'm';
                }

                return new CostoInsumo(
                    $insumo->nombre,
                    $insumo->tipoCobro,
                    $costoLote,
                    $costoLote / $unidades,
                    $cantidad,
                    $unidad,
                    sprintf(
                        '%s m (%s m por prenda × %d prendas) a %s por %s.',
                        $this->num($metros, 2),
                        $this->num($insumo->cantidadPorUnidad, 2),
                        $unidades,
                        $this->dinero($insumo->precio),
                        $unidad === 'kg' ? 'kilo' : 'metro'
                    ),
                    precioEsEstimado: $insumo->precioEsEstimado,
                );

            default:
                throw new ExcepcionCosto(
                    "El insumo «{$insumo->nombre}» tiene un tipo de cobro desconocido: «{$insumo->tipoCobro}»."
                );
        }
    }

    // -----------------------------------------------------------------
    // Auxiliares
    // -----------------------------------------------------------------

    /** @return array<string, InsumoCosteable> rol => tela */
    private function telasPorRol(): array
    {
        $telas = [];

        foreach ($this->insumos as $insumo) {
            if ($insumo->esTela()) {
                $telas[(string) $insumo->rolTela] = $insumo;
            }
        }

        return $telas;
    }

    /**
     * Reparte un lote de otro tamaño respetando las proporciones de la
     * curva original.
     *
     * Usa el método del resto mayor: se reparte la parte entera y las
     * unidades que sobran van a las tallas con mayor fracción pendiente.
     * Así el total escalado es EXACTAMENTE el pedido, sin que se pierda
     * ni sobre una prenda por redondeo.
     *
     * @param array<string, int> $curva
     * @return array<string, int>
     */
    private function reescalarCurva(array $curva, int $objetivo): array
    {
        $total = array_sum($curva);

        if ($total <= 0) {
            return [];
        }

        $exactos   = [];
        $escalada  = [];
        $asignadas = 0;

        foreach ($curva as $talla => $cantidad) {
            $exacto            = ($cantidad / $total) * $objetivo;
            $exactos[$talla]   = $exacto - floor($exacto);
            $escalada[$talla]  = (int) floor($exacto);
            $asignadas        += $escalada[$talla];
        }

        arsort($exactos);

        foreach (array_keys($exactos) as $talla) {
            if ($asignadas >= $objetivo) {
                break;
            }

            $escalada[$talla]++;
            $asignadas++;
        }

        return array_filter($escalada, static fn (int $c): bool => $c > 0);
    }

    private function num(float $valor, int $decimales): string
    {
        return number_format($valor, $decimales, ',', '.');
    }

    private function dinero(float $valor): string
    {
        return '$' . number_format($valor, 0, ',', '.');
    }
}
