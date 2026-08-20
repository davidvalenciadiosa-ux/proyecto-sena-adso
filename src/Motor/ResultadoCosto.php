<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Resultado completo del costeo de un lote.
 */
final class ResultadoCosto
{
    /**
     * @param array<string, CostoTalla>  $tallas         talla => costo
     * @param array<int, CostoInsumo>    $insumos        desglose de insumos del lote
     * @param array<string, float>       $metrosPorRol   rol => metros totales a comprar
     * @param array<string, float>       $kilosPorRol    rol => kilos totales (si se vende por kilo)
     */
    public function __construct(
        public readonly array $tallas,
        public readonly array $insumos,
        public readonly array $procesos,
        public readonly int $unidadesTotales,
        public readonly float $inversionTotal,
        public readonly float $costoPromedioPonderado,
        public readonly float $precioSugeridoPromedio,
        public readonly float $margenObjetivoPct,
        public readonly array $metrosPorRol,
        public readonly array $kilosPorRol,
    ) {
    }

    public function talla(string $talla): CostoTalla
    {
        if (!isset($this->tallas[$talla])) {
            throw new ExcepcionCosto("La talla «{$talla}» no está en el lote.");
        }

        return $this->tallas[$talla];
    }

    /**
     * Utilidad total del lote si todo se vende al precio sugerido.
     */
    public function utilidadTotal(): float
    {
        $ingreso = 0.0;

        foreach ($this->tallas as $talla) {
            $ingreso += $talla->precioSugerido * $talla->cantidad;
        }

        return $ingreso - $this->inversionTotal;
    }

    /**
     * Comprobación de coherencia: la suma de los costos por talla tiene
     * que dar exactamente la inversión total. Si no cuadra, hay un error
     * de prorrateo en alguna parte y los dos números que se le muestran
     * al usuario se contradicen.
     */
    public function cuadra(float $tolerancia = 0.01): bool
    {
        $suma = 0.0;

        foreach ($this->tallas as $talla) {
            $suma += $talla->costoTotal();
        }

        return abs($suma - $this->inversionTotal) <= $tolerancia;
    }

    /**
     * Costo unitario de la talla más barata del lote.
     *
     * Es la referencia contra la que se mide todo lo demás. Que la M
     * cueste $24.000 no dice nada; que cueste $2.400 más que la S lo dice
     * todo.
     */
    public function costoMinimo(): float
    {
        $costos = array_map(
            static fn (CostoTalla $t): float => $t->costoUnitario,
            $this->tallas
        );

        return $costos === [] ? 0.0 : min($costos);
    }

    public function tallaMasBarata(): string
    {
        $minima = null;

        foreach ($this->tallas as $talla) {
            if ($minima === null || $talla->costoUnitario < $minima->costoUnitario) {
                $minima = $talla;
            }
        }

        return $minima?->talla ?? '';
    }

    /** Cuánto más cuesta una talla que la más barata del lote. */
    public function sobrecostoDe(string $talla): float
    {
        return $this->talla($talla)->costoUnitario - $this->costoMinimo();
    }

    /**
     * LO QUE SE PIERDE VENDIENDO TODAS LAS TALLAS AL MISMO PRECIO.
     *
     * Es la suma de lo que cada talla cuesta por encima de la más
     * barata, multiplicada por sus unidades. Si la marca fija un solo
     * precio —que es lo que hace absolutamente todo el mundo— y lo
     * calcula sobre el costo de la talla más barata, esta es exactamente
     * la plata que deja de ganar en cada lote.
     *
     * No es un número teórico: sale de que una XL lleva más tela que una
     * S, y de que las curvas cargadas a tallas grandes cruzan antes los
     * umbrales de ancho de rollo.
     */
    public function perdidaPorPrecioUnico(): float
    {
        $minimo  = $this->costoMinimo();
        $perdida = 0.0;

        foreach ($this->tallas as $talla) {
            $perdida += ($talla->costoUnitario - $minimo) * $talla->cantidad;
        }

        return $perdida;
    }

    /** Insumos cuyo costo está inflado por un mínimo de compra. */
    public function insumosConMinimoDesperdiciado(): array
    {
        return array_values(array_filter(
            $this->insumos,
            static fn (CostoInsumo $i): bool => $i->hayDesperdicioPorMinimo
        ));
    }

    /** Insumos que se costearon con un precio del catálogo compartido. */
    public function insumosConPrecioEstimado(): array
    {
        return array_values(array_filter(
            $this->insumos,
            static fn (CostoInsumo $i): bool => $i->precioEsEstimado
        ));
    }

    /**
     * Qué parte del costo unitario se apoya en precios que la marca no
     * ha confirmado.
     *
     * No es un adorno de interfaz. Un costo construido con precios ajenos
     * no sirve para calibrar contra la producción propia: el histórico
     * estaría mezclando el taller de esta marca con precios genéricos.
     * El usuario tiene que poder ver de un vistazo cuánto de su número
     * todavía es prestado.
     */
    public function proporcionEstimada(): float
    {
        if ($this->inversionTotal <= 0) {
            return 0.0;
        }

        $estimado = 0.0;

        foreach ($this->insumosConPrecioEstimado() as $insumo) {
            $estimado += $insumo->costoLote;
        }

        return $estimado / $this->inversionTotal;
    }

    public function tienePreciosEstimados(): bool
    {
        return $this->insumosConPrecioEstimado() !== [];
    }
}
