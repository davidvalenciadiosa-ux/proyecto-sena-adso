<?php

declare(strict_types=1);

namespace Trazo\Servicio;

use Trazo\Motor\Escalador;
use Trazo\Motor\MotorConsumo;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Repositorio\RepositorioInsumos;

/**
 * MOLDE — El eje del escalón.
 *
 * Las cuatro fichas de «¿Cómo te gusta que quede?» no son categorías:
 * son coordenadas. Ajustada, Normal, Holgada y Oversize valen 48, 52, 56
 * y 60 centímetros de ancho de pecho. Puestas sobre una regla, se puede
 * dibujar debajo el sitio exacto donde cada talla deja de caber a lo
 * ancho del rollo.
 *
 * Y entonces pasa lo único que una tabla de recargos no puede imitar:
 * al cambiar de rollo de 1,50 m a uno de 1,20 m, las fichas se quedan
 * donde están y LAS MARCAS SE MUEVEN. Ahí queda demostrado, sin una sola
 * palabra, que dónde cae el salto lo decide el ancho del rollo y no el
 * diseño.
 *
 * Dos decisiones de fondo:
 *
 * 1. El umbral NO depende de la talla. Es una propiedad de la fórmula de
 *    la pieza y del ancho del rollo. Lo que hace la talla es DESPLAZARLO:
 *    si la XL suma 6 cm al pecho, alcanza el mismo límite 6 cm antes en
 *    la escala que el usuario está tocando. Por eso basta UNA llamada a
 *    umbralesDeMedida() y luego restar el delta de cada talla, en vez de
 *    una llamada por talla.
 *
 * 2. Las insignias hablan de TELA, no de pesos. Es D-21 —el consumo es la
 *    causa y es barato; el costo es la consecuencia y es ruidoso— y
 *    además es lo que hace viable el cálculo: pedirle el costo a las
 *    cuatro opciones dispararía cuatro costeos completos con su curva de
 *    escala detrás. Aquí son dieciséis trazos de aritmética entera.
 *
 * Este servicio no toca ningún motor. Solo los usa.
 */
final class EjeEscalon
{
    /** Medida sobre la que se dibuja el eje, y márgenes de la regla. */
    private const MEDIDA = 'ancho_pecho';
    private const HOLGURA_REGLA_CM = 2.0;

    /** @var array<string, mixed> */
    private array $catalogo;

    /**
     * Tallas cuyo escalón cae fuera de la regla.
     *
     * «antes» = lo cruzó a la izquierda de la primera opción, o sea que
     * ya está del otro lado desde el principio. «despues» = no lo cruza
     * con ninguna de las opciones que hay.
     *
     * @var array<string, string>
     */
    private array $fuera = [];

    public function __construct(
        private readonly Disenador $disenador = new Disenador(),
        private readonly RepositorioCatalogo $repoCatalogo = new RepositorioCatalogo(),
        private readonly RepositorioInsumos $repoInsumos = new RepositorioInsumos(),
    ) {
        $this->catalogo = require TRAZO_RAIZ . '/config/disenador.php';
    }

    /**
     * Devuelve todo lo que hace falta para pintar el eje.
     *
     * @param array<string, mixed> $elecciones ya saneadas por Disenador::sanear()
     * @return array<string, mixed>|null null si esta configuración no tiene eje
     */
    public function para(array $elecciones): ?array
    {
        // Los grupos de ESTA prenda: un hoodie holgado no mide lo mismo
        // que una camiseta holgada, así que el eje tampoco es el mismo.
        $meta   = $this->disenador->prenda($elecciones);
        $grupos = $this->disenador->gruposDe($meta);

        $opciones = $grupos['corte']['opciones'] ?? [];

        if (count($opciones) < 2) {
            return null;
        }

        // --- La regla ------------------------------------------------
        $valores = [];

        foreach ($opciones as $clave => $opcion) {
            $valor = $opcion['medidas'][self::MEDIDA] ?? null;

            if ($valor === null) {
                return null;      // sin coordenada no hay eje
            }

            $valores[$clave] = (float) $valor;
        }

        $min = min($valores) - self::HOLGURA_REGLA_CM;
        $max = max($valores) + self::HOLGURA_REGLA_CM;

        // --- Los rollos ----------------------------------------------
        // Una prenda puede llevar más de una tela. El usuario elige la
        // del cuerpo; las demás vienen con la prenda, cada una sobre su
        // propio rollo. Un hoodie es felpa de 1,80 m y rib de 0,90 m.
        $telaId = (int) $elecciones['tela'];
        $fijos  = $meta['roles_fijos'] ?? [];

        $resueltos = $this->repoInsumos->porIds(
            0,
            array_merge([$telaId], array_values($fijos))
        );

        if (!isset($resueltos[$telaId])) {
            return null;
        }

        $anchoCm = (float) $resueltos[$telaId]->anchoTelaCm();

        $parametros = ['principal' => new ParametrosTrazo(
            anchoTelaCm: $anchoCm,
            eficienciaCorte: 0.85,
            mermaPct: 10.0,
        )];

        foreach ($fijos as $rol => $insumoId) {
            if (!isset($resueltos[$insumoId])) {
                return null;
            }

            $parametros[$rol] = new ParametrosTrazo(
                anchoTelaCm: (float) $resueltos[$insumoId]->anchoTelaCm(),
                eficienciaCorte: 0.85,
                mermaPct: 10.0,
            );
        }

        // --- Las tallas del lote y cuánto suma cada una --------------
        $curva  = $this->disenador->curvaDeTallas((int) $elecciones['cantidad']);
        $deltas = $this->repoCatalogo->deltasPorTalla((int) $meta['tipo_prenda_id']);

        $desplazamiento = [];

        foreach (array_keys($curva) as $talla) {
            $desplazamiento[$talla] = (float) ($deltas[$talla][self::MEDIDA] ?? 0.0);
        }

        if ($desplazamiento === []) {
            return null;
        }

        // --- Los umbrales, calculados una sola vez -------------------
        // El rango se ensancha con los desplazamientos para que ninguna
        // talla se quede sin su marca por caer fuera de la regla.
        $prenda = $this->disenador->armarPrenda($elecciones);
        $motor  = MotorConsumo::desdeDefinicion($prenda['piezas'], $prenda['medidas']);

        $umbrales = $motor->umbralesDeMedida(
            self::MEDIDA,
            $parametros,
            $min + min($desplazamiento),
            $max + max($desplazamiento),
        );

        $this->fuera = [];
        $marcas = $this->marcas($umbrales, $desplazamiento, $min, $max);

        // --- El salto de tela de cada opción -------------------------
        $saltos = $this->saltosDeTela($elecciones, array_keys($opciones), $parametros, $curva, $deltas);

        // --- Las fichas, situadas en la regla ------------------------
        $fichas   = [];
        $elegida  = (string) $elecciones['corte'];
        $rango    = $max - $min;

        foreach ($opciones as $clave => $opcion) {
            $fichas[] = [
                'clave'     => (string) $clave,
                'nombre'    => (string) $opcion['nombre'],
                'valor_cm'  => $valores[$clave],
                'posicion'  => round(($valores[$clave] - $min) * 100 / $rango, 2),
                'elegida'   => $clave === $elegida,
                'salto_pct' => $saltos[$clave] ?? null,
            ];
        }

        // Si la prenda lleva más de una tela hay que decir sobre cuál
        // están estas marcas: en un hoodie el cuerpo va en felpa de
        // 1,80 m y los puños en rib de 0,90 m, y el ancho de pecho solo
        // mueve la felpa.
        $telas = [$resueltos[$telaId]->nombre()];

        foreach ($fijos as $insumoId) {
            $telas[] = $resueltos[$insumoId]->nombre();
        }

        return [
            'medida'         => self::MEDIDA,
            'min_cm'         => round($min, 1),
            'max_cm'         => round($max, 1),
            'ancho_rollo_cm' => $anchoCm,
            'tela_nombre'    => $resueltos[$telaId]->nombre(),
            'varias_telas'   => count($telas) > 1,
            'fichas'         => $fichas,
            'marcas'         => $marcas,
            'fuera_de_regla' => $this->fuera,
        ];
    }

    /**
     * Sitúa cada umbral en la escala del usuario, una vez por talla.
     *
     * Un umbral vale, por ejemplo, 57 cm de ancho de pecho. La talla M no
     * suma nada, así que su marca cae en 57. La XL suma 6, así que llega
     * al mismo límite cuando el usuario elige 51. Ese desplazamiento es
     * la razón entera por la que las tallas grandes salen más caras.
     *
     * @param array<int, array<string, mixed>> $umbrales
     * @param array<string, float>             $desplazamiento
     * @return array<int, array<string, mixed>>
     */
    private function marcas(array $umbrales, array $desplazamiento, float $min, float $max): array
    {
        $rango  = $max - $min;
        $marcas = [];

        foreach ($umbrales as $u) {
            foreach ($desplazamiento as $talla => $delta) {
                $enLaEscala = (float) $u['medida_cm'] - $delta;

                // Fuera de la regla no se dibuja marca —no hay dónde—,
                // pero sí se anota. Una talla cuyo escalón queda a la
                // izquierda de la primera opción ya lo cruzó desde antes
                // de empezar, y eso es información, no silencio: es
                // justo el caso de la XL, que es la que más pecho suma.
                if ($enLaEscala < $min) {
                    $this->fuera[(string) $talla] = 'antes';
                    continue;
                }

                if ($enLaEscala > $max) {
                    $this->fuera[(string) $talla] ??= 'despues';
                    continue;
                }

                // El delantero y la espalda miden lo mismo, así que cruzan
                // en el mismo punto. Dos rayas superpuestas no son más
                // información: son una raya más gorda. Se fusionan.
                $llave = $talla . '@' . round($enLaEscala, 2);

                if (isset($marcas[$llave])) {
                    $marcas[$llave]['piezas'][] = (string) $u['pieza_nombre'];
                    continue;
                }

                $marcas[$llave] = [
                    'talla'          => (string) $talla,
                    'medida_cm'      => round($enLaEscala, 2),
                    'posicion'       => round(($enLaEscala - $min) * 100 / $rango, 2),
                    'piezas'         => [(string) $u['pieza_nombre']],
                    'piezas_antes'   => (int) $u['piezas_antes'],
                    'piezas_despues' => (int) $u['piezas_despues'],
                ];
            }
        }

        $marcas = array_values($marcas);

        // De izquierda a derecha, que es como se van a cruzar.
        usort($marcas, static fn (array $a, array $b): int => $a['posicion'] <=> $b['posicion']);

        return $marcas;
    }

    /**
     * Cuánta tela más (o menos) gasta cada opción frente a la elegida.
     *
     * Solo MotorConsumo: ni precios, ni curva de escala, ni MotorCostos.
     *
     * @param array<string, mixed>            $elecciones
     * @param array<int, string>              $claves
     * @param array<string, ParametrosTrazo>  $parametros
     * @param array<string, int>              $curva
     * @param array<string, array<string, float>> $deltas
     * @return array<string, float|null> clave de opción => variación en %
     */
    private function saltosDeTela(
        array $elecciones,
        array $claves,
        array $parametros,
        array $curva,
        array $deltas,
    ): array {
        $metros = [];

        foreach ($claves as $clave) {
            $metros[$clave] = $this->metrosDe(
                array_merge($elecciones, ['corte' => $clave]),
                $parametros,
                $curva,
                $deltas
            );
        }

        $base = $metros[(string) $elecciones['corte']] ?? null;

        if ($base === null || $base <= 0) {
            return [];
        }

        $saltos = [];

        foreach ($metros as $clave => $m) {
            $saltos[$clave] = $m === null ? null : round(($m / $base - 1) * 100, 1);
        }

        return $saltos;
    }

    /**
     * Metros totales del lote para una configuración concreta.
     *
     * @param array<string, mixed>           $elecciones
     * @param array<string, ParametrosTrazo> $parametros
     * @param array<string, int>             $curva
     * @param array<string, array<string, float>> $deltas
     */
    private function metrosDe(
        array $elecciones,
        array $parametros,
        array $curva,
        array $deltas,
    ): ?float {
        try {
            $prenda = $this->disenador->armarPrenda($elecciones);
            $total  = 0.0;

            foreach ($curva as $talla => $unidades) {
                if ($unidades < 1) {
                    continue;
                }

                $medidas = Escalador::aplicar($prenda['medidas'], $deltas[$talla] ?? []);
                $motor   = MotorConsumo::desdeDefinicion($prenda['piezas'], $medidas);

                // analizarUmbrales: false — aquí solo interesan los metros.
                $resultado = $motor->calcular($parametros, $unidades, (string) $talla, false);

                foreach ($motor->roles() as $rol) {
                    $total += $resultado->tela($rol)->metrosFinal;
                }
            }

            return $total;
        } catch (\Throwable) {
            return null;
        }
    }
}
