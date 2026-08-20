<?php

declare(strict_types=1);

namespace Trazo\Motor;

/**
 * Una pieza de patrón ya resuelta a centímetros concretos.
 *
 * La definición que viene del catálogo describe cada eje de forma
 * declarativa:
 *
 *     "ancho": { "medida": "ancho_pecho", "factor": 1, "holgura_cm": 2 }
 *
 * que se evalúa como  medidas[medida] * factor + holgura_cm.
 *
 * NO se usa eval() ni se interpretan cadenas de texto. Además de ser
 * inseguro, impediría lo que hace útil al producto: para avisar del
 * umbral hay que INVERTIR la fórmula («¿con qué ancho de pecho la pieza
 * deja de caber dos veces?»), y eso solo se puede hacer si la relación
 * está descrita como datos.
 *
 * TODA la aritmética de encaje se hace en MILÍMETROS ENTEROS. Con
 * flotantes, floor(91.8 / 15.3) devuelve 5 cuando la respuesta correcta
 * es 6: la división da 5.999999... y el error se traduce en una fila de
 * más y un 20% de tela mal calculada.
 */
final class Pieza
{
    public function __construct(
        public readonly string $clave,
        public readonly string $nombre,
        public readonly string $rolTela,
        public readonly int $cantidadPorPrenda,
        public readonly float $anchoCm,
        public readonly float $altoCm,
        // Origen del ancho. Permite traducir un umbral expresado en
        // centímetros de pieza a la medida que el usuario realmente
        // manipula en el configurador.
        public readonly ?string $medidaAncho = null,
        public readonly float $factorAncho = 1.0,
        public readonly float $holguraAnchoCm = 0.0,
    ) {
    }

    /** Ancho en milímetros enteros. */
    public function anchoMm(): int
    {
        return self::aMilimetros($this->anchoCm);
    }

    /** Alto en milímetros enteros. */
    public function altoMm(): int
    {
        return self::aMilimetros($this->altoCm);
    }

    /** Cuántas piezas de este tipo lleva un lote de N prendas. */
    public function cantidadTotal(int $unidades): int
    {
        return $this->cantidadPorPrenda * $unidades;
    }

    /**
     * Copia de la pieza con otro ancho. Se usa para evaluar hipótesis
     * («¿y si esta pieza midiera un milímetro más?») sin tocar la original.
     */
    public function conAnchoCm(float $anchoCm): self
    {
        return new self(
            $this->clave,
            $this->nombre,
            $this->rolTela,
            $this->cantidadPorPrenda,
            $anchoCm,
            $this->altoCm,
            $this->medidaAncho,
            $this->factorAncho,
            $this->holguraAnchoCm,
        );
    }

    /**
     * Fórmula inversa: qué valor tendría que tener la medida de origen
     * para que la pieza midiera cierto ancho.
     *
     * Devuelve null si el ancho no depende de ninguna medida o si el
     * factor es cero (la medida no influye en el ancho).
     */
    public function medidaParaAnchoCm(float $anchoCm): ?float
    {
        if ($this->medidaAncho === null || abs($this->factorAncho) < 1e-9) {
            return null;
        }

        return ($anchoCm - $this->holguraAnchoCm) / $this->factorAncho;
    }

    /**
     * Construye una pieza a partir de su definición de catálogo y de un
     * juego de medidas concreto (ya escalado a la talla).
     *
     * @param array<string, mixed> $definicion
     * @param array<string, float> $medidas
     */
    public static function desdeDefinicion(array $definicion, array $medidas): self
    {
        $clave = (string) ($definicion['clave'] ?? '');

        if ($clave === '') {
            throw new ExcepcionConsumo('Hay una pieza sin «clave» en la definición del tipo de prenda.');
        }

        $ejeAncho = self::evaluarEje($definicion['ancho'] ?? null, $medidas, $clave, 'ancho');
        $ejeAlto  = self::evaluarEje($definicion['alto']  ?? null, $medidas, $clave, 'alto');

        $cantidad = (int) ($definicion['cantidad'] ?? 1);

        if ($cantidad < 1) {
            throw new ExcepcionConsumo("La pieza «{$clave}» declara una cantidad menor que 1.");
        }

        return new self(
            $clave,
            (string) ($definicion['nombre'] ?? $clave),
            (string) ($definicion['tela'] ?? 'principal'),
            $cantidad,
            $ejeAncho['valor'],
            $ejeAlto['valor'],
            $ejeAncho['medida'],
            $ejeAncho['factor'],
            $ejeAncho['holgura'],
        );
    }

    /**
     * Construye todas las piezas de un tipo de prenda.
     *
     * @param array<string, mixed> $definicionPiezas Contenido de tipos_prenda.piezas
     * @param array<string, float> $medidas
     * @return array<int, self>
     */
    public static function listaDesdeDefinicion(array $definicionPiezas, array $medidas): array
    {
        $lista = $definicionPiezas['piezas'] ?? $definicionPiezas;

        if (!is_array($lista) || $lista === []) {
            throw new ExcepcionConsumo('El tipo de prenda no declara ninguna pieza.');
        }

        $piezas = [];

        foreach ($lista as $definicion) {
            $piezas[] = self::desdeDefinicion((array) $definicion, $medidas);
        }

        return $piezas;
    }

    /**
     * Evalúa un eje declarativo.
     *
     * @param array<string, mixed>|null $eje
     * @param array<string, float>      $medidas
     * @return array{valor: float, medida: string|null, factor: float, holgura: float}
     */
    private static function evaluarEje(?array $eje, array $medidas, string $clave, string $nombreEje): array
    {
        if ($eje === null) {
            throw new ExcepcionConsumo("La pieza «{$clave}» no declara su {$nombreEje}.");
        }

        $medida  = isset($eje['medida']) ? (string) $eje['medida'] : null;
        $factor  = (float) ($eje['factor'] ?? 1.0);
        $holgura = (float) ($eje['holgura_cm'] ?? 0.0);

        if ($medida === null) {
            // Eje de valor fijo: sin medida de origen, solo la holgura.
            return ['valor' => $holgura, 'medida' => null, 'factor' => 0.0, 'holgura' => $holgura];
        }

        if (!array_key_exists($medida, $medidas)) {
            throw new ExcepcionConsumo(
                "La pieza «{$clave}» usa la medida «{$medida}» en su {$nombreEje}, "
                . 'pero esa medida no está definida para esta prenda.'
            );
        }

        $valor = ((float) $medidas[$medida]) * $factor + $holgura;

        if ($valor <= 0) {
            throw new ExcepcionConsumo(
                "El {$nombreEje} calculado de la pieza «{$clave}» es {$valor} cm. "
                . 'Revisa las medidas: ninguna pieza puede tener una dimensión de cero o negativa.'
            );
        }

        return ['valor' => $valor, 'medida' => $medida, 'factor' => $factor, 'holgura' => $holgura];
    }

    /**
     * Convierte centímetros a milímetros enteros.
     *
     * Es el único punto donde se pasa de flotante a entero, y se hace
     * con round() y no con casteo directo: (int) (9.1 * 10) da 90 en
     * PHP porque 9.1*10 vale 90.99999999999999.
     */
    public static function aMilimetros(float $centimetros): int
    {
        return (int) round($centimetros * 10);
    }
}
