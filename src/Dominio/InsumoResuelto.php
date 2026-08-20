<?php

declare(strict_types=1);

namespace Trazo\Dominio;

use Trazo\Motor\InsumoCosteable;

/**
 * Un insumo del catálogo, resuelto contra los ajustes de una marca.
 *
 * Es el punto donde se decide de dónde sale cada dato:
 *
 *   - Si la marca sobrescribió el campo, se usa el valor de la marca.
 *   - Si no, se hereda el del catálogo y el campo queda marcado como
 *     ESTIMADO.
 *
 * La distinción no es cosmética. Un costo construido con precios ajenos
 * no sirve para calibrar contra la producción propia: el histórico
 * estaría comparando el consumo real de este taller con precios de otro.
 * Por eso la procedencia viaja hasta el resultado del costeo.
 */
final class InsumoResuelto
{
    /** Campos que la marca puede sobrescribir. */
    private const CAMPOS = [
        'precio', 'minimo_compra', 'costo_montaje',
        'ancho_tela_cm', 'gramaje_g_m2', 'unidad_venta',
    ];

    /**
     * @param array<string, mixed>      $catalogo Fila de insumos
     * @param array<string, mixed>|null $ajuste   Fila de marca_insumos, si existe
     */
    public function __construct(
        private readonly array $catalogo,
        private readonly ?array $ajuste = null,
    ) {
    }

    public function id(): int
    {
        return (int) $this->catalogo['id'];
    }

    public function nombre(): string
    {
        return (string) $this->catalogo['nombre'];
    }

    public function categoria(): string
    {
        return (string) $this->catalogo['categoria'];
    }

    public function tipoCobro(): string
    {
        return (string) $this->catalogo['tipo_cobro'];
    }

    public function esTela(): bool
    {
        return $this->categoria() === 'tela';
    }

    /** ¿Este insumo es propio de la marca, o del catálogo compartido? */
    public function esDeLaMarca(): bool
    {
        return $this->catalogo['marca_id'] !== null;
    }

    public function proveedor(): string
    {
        $propio = $this->ajuste['proveedor_propio'] ?? null;

        return (string) ($propio !== null && $propio !== ''
            ? $propio
            : ($this->catalogo['proveedor_nombre'] ?? ''));
    }

    public function notas(): ?string
    {
        return $this->ajuste['notas'] ?? null;
    }

    /**
     * Valor efectivo de un campo: el de la marca si lo sobrescribió, si
     * no el del catálogo.
     */
    public function valor(string $campo): mixed
    {
        if (!in_array($campo, self::CAMPOS, true)) {
            return $this->catalogo[$campo] ?? null;
        }

        $propio = $this->ajuste[$campo] ?? null;

        return $propio !== null && $propio !== '' ? $propio : ($this->catalogo[$campo] ?? null);
    }

    /** ¿Este campo lo confirmó la marca? */
    public function esPropio(string $campo): bool
    {
        if ($this->esDeLaMarca()) {
            return true; // Insumo creado por la marca: todo es suyo.
        }

        $propio = $this->ajuste[$campo] ?? null;

        return $propio !== null && $propio !== '';
    }

    /** ¿El campo se está heredando del catálogo? */
    public function esEstimado(string $campo): bool
    {
        return !$this->esPropio($campo);
    }

    /** El dato que más importa: si el PRECIO es propio o prestado. */
    public function precioEsEstimado(): bool
    {
        return $this->esEstimado('precio');
    }

    public function precio(): float
    {
        return (float) $this->valor('precio');
    }

    public function unidadVenta(): string
    {
        return (string) $this->valor('unidad_venta');
    }

    public function anchoTelaCm(): ?float
    {
        $valor = $this->valor('ancho_tela_cm');

        return $valor === null ? null : (float) $valor;
    }

    public function gramajeGM2(): ?float
    {
        $valor = $this->valor('gramaje_g_m2');

        return $valor === null ? null : (float) $valor;
    }

    public function minimoCompra(): ?int
    {
        $valor = $this->valor('minimo_compra');

        return $valor === null ? null : (int) $valor;
    }

    public function costoMontaje(): ?float
    {
        $valor = $this->valor('costo_montaje');

        return $valor === null ? null : (float) $valor;
    }

    public function composicion(): ?string
    {
        return $this->catalogo['composicion'] ?? null;
    }

    /** Campos que la marca sobrescribió, para mostrarlos en la interfaz. */
    public function camposPropios(): array
    {
        if ($this->esDeLaMarca()) {
            return self::CAMPOS;
        }

        return array_values(array_filter(self::CAMPOS, fn (string $c): bool => $this->esPropio($c)));
    }

    /**
     * Traduce al objeto que entiende el motor de costos.
     *
     * El motor nunca supo que existe un catálogo compartido ni ajustes
     * por marca: recibe valores ya resueltos. Por eso el cambio de
     * modelo de precios no obligó a tocar una línea de MotorCostos.
     */
    public function aInsumoCosteable(float $cantidadPorUnidad = 1.0, ?string $rolTela = null): InsumoCosteable
    {
        return new InsumoCosteable(
            nombre: $this->nombre(),
            tipoCobro: $this->tipoCobro(),
            precio: $this->precio(),
            unidadVenta: $this->unidadVenta(),
            cantidadPorUnidad: $cantidadPorUnidad,
            minimoCompra: $this->minimoCompra(),
            costoMontaje: $this->costoMontaje(),
            rolTela: $rolTela,
            anchoTelaCm: $this->anchoTelaCm(),
            gramajeGM2: $this->gramajeGM2(),
            categoria: $this->categoria(),
            precioEsEstimado: $this->precioEsEstimado(),
        );
    }
}
