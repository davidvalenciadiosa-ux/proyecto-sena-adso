<?php

declare(strict_types=1);

namespace Trazo\Servicio;

use Trazo\Nucleo\Texto;

/**
 * Arma el contenido de una ficha técnica.
 *
 * ---------------------------------------------------------------------
 * QUÉ LLEVA Y QUÉ NO
 * ---------------------------------------------------------------------
 * La ficha lleva especificaciones y cantidades: medidas por talla, tela
 * con ancho y composición, insumos, procesos, curva y metros de tela.
 *
 * NO lleva precios ni costos. Es un documento que va al taller para que
 * cotice, no un extracto de la estructura de costos de la marca. Mandar
 * el costeo sería regalar la posición negociadora.
 *
 * ---------------------------------------------------------------------
 * POR QUÉ SE CONGELA
 * ---------------------------------------------------------------------
 * Todo se resuelve una vez y se guarda en JSON. Si mañana cambia una
 * medida o el ancho de la tela, el enlace que el taller tiene abierto
 * tiene que seguir mostrando exactamente lo que cotizó. Una ficha que
 * cambia sola no es un documento, es una trampa.
 */
final class GeneradorFicha
{
    /**
     * @return array<string, mixed>
     */
    public static function construir(ContextoReferencia $contexto, string $marcaNombre): array
    {
        $referencia = $contexto->referencia;
        $medidas    = $contexto->medidasPorTalla();
        $curva      = $contexto->curva();

        // --- Consumo de tela, talla por talla -------------------------
        $parametros = $contexto->parametrosPorRol();
        $consumo    = [];

        foreach ($contexto->tallasDelLote() as $fila) {
            $talla     = $fila['talla'];
            $resultado = $contexto->motorConsumo($medidas[$talla])
                ->calcular($parametros, $fila['cantidad'], $talla, false);

            foreach ($resultado->roles() as $rol) {
                $tela = $resultado->tela($rol);
                $consumo[$rol]['total_m'] = round(($consumo[$rol]['total_m'] ?? 0) + $tela->metrosFinal, 2);
                $consumo[$rol]['por_talla'][$talla] = [
                    'total_m'   => round($tela->metrosFinal, 2),
                    'unitario_m' => round($tela->metrosPorUnidad(), 3),
                ];
            }
        }

        // --- Telas ----------------------------------------------------
        $telas = [];

        foreach ($contexto->roles() as $rol) {
            $telas[] = [
                'rol'         => $rol,
                'nombre'      => $contexto->nombreTela($rol),
                'ancho_cm'    => $contexto->anchoTela($rol),
                'composicion' => $contexto->composicionTela($rol),
                'gramaje'     => $contexto->gramajeTela($rol),
                'consumo_m'   => $consumo[$rol]['total_m'] ?? null,
            ];
        }

        // --- Medidas: solo las que el patrón realmente usa -------------
        $nombresMedida = array_keys($contexto->medidasBase());

        $tablaMedidas = [];

        foreach ($nombresMedida as $medida) {
            $fila = ['medida' => Texto::medida($medida), 'clave' => $medida, 'valores' => []];

            foreach ($medidas as $talla => $valores) {
                $fila['valores'][$talla] = round((float) $valores[$medida], 1);
            }

            $tablaMedidas[] = $fila;
        }

        return [
            'formato'     => 1,
            'generada_en' => date('Y-m-d H:i'),
            'marca'       => $marcaNombre,
            'referencia'  => [
                'nombre'      => $referencia['nombre'],
                'codigo'      => $referencia['codigo'],
                'tipo_prenda' => $referencia['tipo_prenda'],
                'talla_base'  => $referencia['talla_base'],
            ],
            'tallas'   => array_keys($curva),
            'curva'    => $curva,
            'unidades' => array_sum($curva),
            'telas'    => $telas,
            'medidas'  => $tablaMedidas,
            'insumos'  => $contexto->insumosParaFicha(),
            'procesos' => $contexto->procesosParaFicha(),
            'merma_pct' => (float) $referencia['merma_pct'],
        ];
    }
}
