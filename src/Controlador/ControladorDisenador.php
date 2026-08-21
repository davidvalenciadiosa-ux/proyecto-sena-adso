<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Vista;
use Trazo\Servicio\Disenador;
use Trazo\Servicio\EjeEscalon;

/**
 * Diseñador público. Es la puerta de entrada del sitio.
 *
 * ---------------------------------------------------------------------
 * SIN CUENTA, SIN JERGA, SIN COMPROMISO
 * ---------------------------------------------------------------------
 * Quien entra aquí no sabe qué es una merma, ni un trazo, ni un ancho de
 * rollo, y no tiene por qué saberlo. Quiere mandar a hacer camisetas y
 * quiere saber cuánto le va a costar.
 *
 * La única palabra técnica que sobrevive en la pantalla es «tela», y solo
 * porque el ancho del rollo es lo que hace que el costo dé saltos — y ese
 * salto es justamente lo que ninguna otra herramienta le va a mostrar.
 */
final class ControladorDisenador
{
    public function __construct(
        private readonly Disenador $disenador = new Disenador(),
        private readonly EjeEscalon $eje = new EjeEscalon(),
    ) {
    }

    /** La página. Se pinta ya calculada, sin esperar al JavaScript. */
    public function pagina(): void
    {
        $elecciones = $this->disenador->sanear($_GET);

        try {
            $resultado = $this->disenador->calcular($elecciones);
        } catch (\Throwable $e) {
            $resultado = null;
        }

        echo Vista::renderParcial('disenar/pagina', [
            'catalogo'   => $this->disenador->catalogo(),
            // Solo los grupos de ESTA prenda, con sus opciones: un hoodie
            // no pregunta por la manga y solo se hace en felpa.
            'grupos'     => $this->disenador->gruposDe($this->disenador->prenda($elecciones)),
            'elecciones' => $elecciones,
            'inicial'    => $resultado !== null ? $this->resumir($resultado, $elecciones) : null,
        ]);
    }

    /** Recalcula al mover cualquier control. */
    public function calcular(): void
    {
        $crudo = json_decode((string) file_get_contents('php://input'), true);
        $elecciones = $this->disenador->sanear(is_array($crudo) ? $crudo : $_POST);

        try {
            $resultado = $this->disenador->calcular($elecciones);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        $this->json(['ok' => true] + $this->resumir($resultado, $elecciones));
    }

    /**
     * Traduce el resultado de los motores a lo que la pantalla necesita.
     * Aquí se pierde toda la jerga: lo que sale son pesos y centímetros.
     *
     * @param array<string, mixed> $r
     * @param array<string, mixed> $elecciones
     * @return array<string, mixed>
     */
    private function resumir(array $r, array $elecciones): array
    {
        $costeo = $r['costeo'];

        // Desglose agrupado como lo entiende una persona, no por
        // tipo_cobro. «La tela», «la confección», «lo que le pusiste».
        $grupos = ['tela' => 0.0, 'decoracion' => 0.0, 'detalles' => 0.0, 'confeccion' => 0.0];

        foreach ($costeo->insumos as $insumo) {
            $destino = match (true) {
                str_contains(strtolower($insumo->nombre), 'jersey'),
                str_contains(strtolower($insumo->nombre), 'felpa'),
                str_contains(strtolower($insumo->nombre), 'rib')     => 'tela',
                str_contains(strtolower($insumo->nombre), 'estampado'),
                str_contains(strtolower($insumo->nombre), 'bordado') => 'decoracion',
                default                                              => 'detalles',
            };

            $grupos[$destino] += $insumo->costoUnitario;
        }

        foreach ($costeo->procesos as $proceso) {
            $grupos['confeccion'] += $proceso->costoUnitario;
        }

        $escala = [];

        foreach ($r['escala'] as $punto) {
            $escala[] = [
                'unidades' => $punto->unidades,
                'costo'    => round($punto->costoUnitario),
                'actual'   => $punto->unidades === $r['cantidad'],
            ];
        }

        $tallas = [];

        foreach ($costeo->tallas as $talla => $fila) {
            $tallas[] = [
                'talla'      => (string) $talla,
                'cantidad'   => $fila->cantidad,
                'costo'      => round($fila->costoUnitario),
                'sobrecosto' => round($costeo->sobrecostoDe((string) $talla)),
            ];
        }

        return [
            'costo'      => round($costeo->costoPromedioPonderado),
            'precio'     => round($costeo->precioSugeridoPromedio),
            'inversion'  => round($costeo->inversionTotal),
            'metros'     => round(array_sum($costeo->metrosPorRol), 1),
            'metros_und' => round(array_sum($costeo->metrosPorRol) / max(1, $r['cantidad']), 2),
            'ancho_cm'   => $r['ancho_cm'],
            'grupos'     => array_map(static fn (float $v): int => (int) round($v), $grupos),
            'escala'     => $escala,
            'tallas'     => $tallas,
            'perdida'    => round($costeo->perdidaPorPrecioUnico()),
            'medidas'    => $r['medidas'],
            'piezas'     => $r['piezas'],
            'aviso'      => $this->disenador->avisoDeCorte($elecciones),
            // El eje del escalon: donde deja de caber cada talla, medido
            // sobre el rollo que este elegido en este momento.
            'eje'        => $this->eje->para($elecciones),
        ];
    }

    /** @param array<string, mixed> $datos */
    private function json(array $datos, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
