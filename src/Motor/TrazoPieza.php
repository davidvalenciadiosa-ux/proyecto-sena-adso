<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Resultado del trazo de un tipo de pieza dentro de un lote.
 *
 * Guarda los pasos intermedios y no solo el total, porque el usuario
 * tiene que poder ver POR QUÉ una prenda consume lo que consume: si el
 * problema es que una pieza solo cabe una vez por fila, el desglose lo
 * muestra de inmediato.
 */
final class TrazoPieza
{
    public function __construct(
        public readonly string $clave,
        public readonly string $nombre,
        public readonly float $anchoPiezaCm,
        public readonly float $altoPiezaCm,
        public readonly int $cantidadPorPrenda,
        public readonly int $cantidadTotal,
        public readonly int $piezasPorFila,
        public readonly int $filas,
        public readonly int $largoMm,
    ) {
    }

    public function largoCm(): float
    {
        return $this->largoMm / 10;
    }

    public function largoM(): float
    {
        return $this->largoMm / 1000;
    }

    /**
     * Fracción del ancho del rollo que esta pieza aprovecha.
     * Un valor bajo señala dónde se está botando tela.
     */
    public function aprovechamientoAncho(int $anchoUtilMm): float
    {
        if ($anchoUtilMm <= 0) {
            return 0.0;
        }

        return ($this->piezasPorFila * Pieza::aMilimetros($this->anchoPiezaCm)) / $anchoUtilMm;
    }
}
