<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Aplica el escalado de tallas a un juego de medidas.
 *
 * El escalado NO es proporcional ni uniforme. En una ficha técnica de
 * producción el pecho puede subir +3 cm constante mientras el largo sube
 * +2 cm en una talla y +2,5 cm en la siguiente. Por eso cada talla
 * declara sus propios incrementos respecto de la talla base, en vez de
 * un único porcentaje o un único incremento por medida.
 */
final class Escalador
{
    /**
     * @param array<string, float> $medidasBase Medidas en la talla base
     * @param array<string, float> $deltas      Incrementos de la talla destino
     * @return array<string, float>
     */
    public static function aplicar(array $medidasBase, array $deltas): array
    {
        $escaladas = $medidasBase;

        foreach ($deltas as $medida => $delta) {
            if (!array_key_exists($medida, $medidasBase)) {
                throw new ExcepcionConsumo(
                    "El escalado declara un incremento para «{$medida}», "
                    . 'pero esa medida no existe en la talla base.'
                );
            }

            $valor = (float) $medidasBase[$medida] + (float) $delta;

            if ($valor <= 0) {
                throw new ExcepcionConsumo(
                    "Al escalar, la medida «{$medida}» queda en {$valor} cm. "
                    . 'Revisa los incrementos de esta talla.'
                );
            }

            $escaladas[$medida] = $valor;
        }

        return $escaladas;
    }

    /**
     * Escala una curva completa de tallas.
     *
     * @param array<string, float>                $medidasBase
     * @param array<string, array<string, float>> $deltasPorTalla  talla => deltas
     * @return array<string, array<string, float>>                 talla => medidas
     */
    public static function curva(array $medidasBase, array $deltasPorTalla): array
    {
        $curva = [];

        foreach ($deltasPorTalla as $talla => $deltas) {
            $curva[$talla] = self::aplicar($medidasBase, $deltas);
        }

        return $curva;
    }
}
