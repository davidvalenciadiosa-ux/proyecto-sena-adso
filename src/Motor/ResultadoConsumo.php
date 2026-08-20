<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Resultado completo del cálculo de consumo de una talla dentro de un lote.
 */
final class ResultadoConsumo
{
    /**
     * @param array<string, TrazoTela> $telas rol => trazo
     */
    public function __construct(
        public readonly string $talla,
        public readonly int $unidades,
        public readonly array $telas,
    ) {
    }

    public function tela(string $rol): TrazoTela
    {
        if (!isset($this->telas[$rol])) {
            throw new ExcepcionConsumo("No se trazó ninguna tela con el rol «{$rol}».");
        }

        return $this->telas[$rol];
    }

    /** @return array<int, string> */
    public function roles(): array
    {
        return array_keys($this->telas);
    }

    /**
     * Suma de metros de todas las telas.
     *
     * Se expone porque el brief lo pide como resumen, pero el detalle
     * por rol es el dato que sirve: sumar metros de felpa con metros de
     * rib no tiene sentido físico ni económico (distinto ancho, distinto
     * precio, distinto proveedor).
     */
    public function metrosTotales(): float
    {
        return array_sum(array_map(
            static fn (TrazoTela $t): float => $t->metrosFinal,
            $this->telas
        ));
    }

    public function metrosBaseTotales(): float
    {
        return array_sum(array_map(
            static fn (TrazoTela $t): float => $t->metrosBase,
            $this->telas
        ));
    }

    public function metrosTotalesPorUnidad(): float
    {
        return $this->unidades > 0 ? $this->metrosTotales() / $this->unidades : 0.0;
    }

    /** @return array<int, AvisoUmbral> */
    public function avisos(): array
    {
        $avisos = [];

        foreach ($this->telas as $tela) {
            foreach ($tela->avisos as $aviso) {
                $avisos[] = $aviso;
            }
        }

        // El aviso con mayor impacto sobre el consumo va primero.
        usort(
            $avisos,
            static fn (AvisoUmbral $a, AvisoUmbral $b): int
                => abs($b->variacionConsumo) <=> abs($a->variacionConsumo)
        );

        return $avisos;
    }
}
