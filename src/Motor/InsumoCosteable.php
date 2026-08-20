<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Un insumo con todo lo necesario para costearlo.
 *
 * Separa dos cosas que suelen confundirse y que tienen que ir aparte:
 *
 *   tipo_cobro    cómo se calcula el costo (por metro, por unidad,
 *                 con mínimo de compra, con montaje, por lote)
 *   unidad_venta  en qué unidad lo factura el proveedor
 *
 * La distinción importa porque en Medellín la tela de punto se consume
 * en metros pero se compra por kilo. El motor calcula metros con la
 * geometría y luego los convierte a kilos para poder ponerles precio.
 */
final class InsumoCosteable
{
    public const COBRO_POR_METRO        = 'por_metro';
    public const COBRO_POR_UNIDAD       = 'por_unidad';
    public const COBRO_CON_MINIMO       = 'por_unidad_con_minimo';
    public const COBRO_MONTAJE_MAS_UNIDAD = 'montaje_mas_unidad';
    public const COBRO_POR_LOTE         = 'por_lote';

    public const VENTA_METRO  = 'metro';
    public const VENTA_KILO   = 'kilo';
    public const VENTA_UNIDAD = 'unidad';
    public const VENTA_LOTE   = 'lote';

    public function __construct(
        public readonly string $nombre,
        public readonly string $tipoCobro,
        public readonly float $precio,
        public readonly string $unidadVenta = self::VENTA_UNIDAD,
        /** Cuánto lleva cada prenda. Para telas se ignora: lo dice el motor de consumo. */
        public readonly float $cantidadPorUnidad = 1.0,
        public readonly ?int $minimoCompra = null,
        public readonly ?float $costoMontaje = null,
        /**
         * Si está definido, este insumo ES la tela de ese rol y su
         * consumo lo calcula el motor de consumo, no cantidadPorUnidad.
         */
        public readonly ?string $rolTela = null,
        public readonly ?float $anchoTelaCm = null,
        public readonly ?float $gramajeGM2 = null,
        public readonly string $categoria = 'otro',
        /**
         * true cuando el precio viene del catálogo compartido y no de un
         * precio propio de la marca. El costeo sigue funcionando, pero el
         * resultado tiene que declarar qué parte se apoya en una
         * estimación ajena: un costo construido con precios de otro no
         * sirve para calibrar contra la producción propia.
         */
        public readonly bool $precioEsEstimado = false,
    ) {
        if ($this->precio < 0) {
            throw new ExcepcionCosto("El insumo «{$this->nombre}» tiene un precio negativo.");
        }

        if ($this->cantidadPorUnidad <= 0) {
            throw new ExcepcionCosto(
                "El insumo «{$this->nombre}» declara una cantidad por prenda de "
                . "{$this->cantidadPorUnidad}. Tiene que ser mayor que cero."
            );
        }

        if ($this->tipoCobro === self::COBRO_CON_MINIMO && $this->minimoCompra === null) {
            throw new ExcepcionCosto(
                "El insumo «{$this->nombre}» se cobra con mínimo de compra pero no declara cuál es."
            );
        }

        if ($this->tipoCobro === self::COBRO_MONTAJE_MAS_UNIDAD && $this->costoMontaje === null) {
            throw new ExcepcionCosto(
                "El insumo «{$this->nombre}» se cobra con montaje pero no declara el costo del montaje."
            );
        }

        if ($this->unidadVenta === self::VENTA_KILO) {
            if ($this->anchoTelaCm === null || $this->gramajeGM2 === null) {
                throw new ExcepcionCosto(
                    "El insumo «{$this->nombre}» se vende por kilo, así que necesita ancho de tela "
                    . 'y gramaje para poder convertir los metros consumidos en kilos.'
                );
            }
        }
    }

    public function esTela(): bool
    {
        return $this->rolTela !== null;
    }

    /**
     * Convierte metros de tela en kilos.
     *
     *     kg = metros × (ancho_cm ÷ 100) × (gramaje_g_m2 ÷ 1000)
     *
     * Es decir: metros × ancho en metros = área en m², y el gramaje dice
     * cuánto pesa cada m².
     */
    public function metrosAKilos(float $metros): float
    {
        if ($this->anchoTelaCm === null || $this->gramajeGM2 === null) {
            throw new ExcepcionCosto(
                "No se puede convertir a kilos el insumo «{$this->nombre}»: "
                . 'falta el ancho de tela o el gramaje.'
            );
        }

        return $metros * ($this->anchoTelaCm / 100) * ($this->gramajeGM2 / 1000);
    }
}
