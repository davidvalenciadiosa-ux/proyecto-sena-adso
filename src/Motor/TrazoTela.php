<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Resultado del trazo de un rol de tela (principal, rib, ...).
 *
 * Los tres consumos se conservan por separado a propósito:
 *
 *   metrosBase   geometría + eficiencia + merma, SIN calibrar
 *   factor       el ajuste aprendido que se aplicó
 *   metrosFinal  metrosBase * factor  (lo que se le muestra al usuario)
 *
 * Si solo se guardara el final, el factor de la siguiente producción se
 * mediría contra una línea base ya corregida, los factores se
 * compondrían unos sobre otros y el promedio terminaría borrando lo
 * aprendido. El factor SIEMPRE se calcula como real / base.
 */
final class TrazoTela
{
    /**
     * @param array<int, TrazoPieza>  $piezas
     * @param array<int, AvisoUmbral> $avisos
     */
    public function __construct(
        public readonly string $rol,
        public readonly ParametrosTrazo $parametros,
        public readonly int $unidades,
        public readonly array $piezas,
        public readonly int $largoTotalMm,
        public readonly float $metrosGeometricos,
        public readonly float $metrosBrutos,
        public readonly float $metrosBase,
        public readonly float $metrosFinal,
        public readonly array $avisos = [],
    ) {
    }

    /** Metros de esta tela por prenda. */
    public function metrosPorUnidad(): float
    {
        return $this->unidades > 0 ? $this->metrosFinal / $this->unidades : 0.0;
    }

    public function metrosBasePorUnidad(): float
    {
        return $this->unidades > 0 ? $this->metrosBase / $this->unidades : 0.0;
    }

    /**
     * Aprovechamiento real del rollo: cuánta de la tela comprada acaba
     * dentro de una pieza. Es el número que explica el desperdicio.
     */
    public function aprovechamiento(): float
    {
        if ($this->metrosFinal <= 0) {
            return 0.0;
        }

        $areaUtilCm2 = 0.0;

        foreach ($this->piezas as $pieza) {
            $areaUtilCm2 += $pieza->anchoPiezaCm * $pieza->altoPiezaCm * $pieza->cantidadTotal;
        }

        $areaCompradaCm2 = ($this->metrosFinal * 100) * $this->parametros->anchoTelaCm;

        return $areaCompradaCm2 > 0 ? $areaUtilCm2 / $areaCompradaCm2 : 0.0;
    }

    /** @return array<int, AvisoUmbral> */
    public function avisosDeRiesgo(): array
    {
        return array_values(array_filter(
            $this->avisos,
            static fn (AvisoUmbral $a): bool => $a->tipo === AvisoUmbral::TIPO_RIESGO
        ));
    }

    /** @return array<int, AvisoUmbral> */
    public function avisosDeAhorro(): array
    {
        return array_values(array_filter(
            $this->avisos,
            static fn (AvisoUmbral $a): bool => $a->tipo === AvisoUmbral::TIPO_AHORRO
        ));
    }
}
