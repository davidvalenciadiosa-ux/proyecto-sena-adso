<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Sesion;
use Trazo\Servicio\ContextoReferencia;

/**
 * Endpoints del configurador en vivo.
 *
 * ---------------------------------------------------------------------
 * DOS ENDPOINTS SEPARADOS, Y NO ES UN DETALLE DE IMPLEMENTACIÓN
 * ---------------------------------------------------------------------
 * El consumo y el costo se calculan por separado a propósito:
 *
 *   consumo()  Solo geometría y ancho de rollo. Es barato y responde a
 *              cada movimiento del control. Es lo que tiene que cambiar
 *              al instante.
 *
 *   costo()    Depende de insumos, mínimos de compra y curva de tallas.
 *              Es más pesado y, sobre todo, mucho más RUIDOSO: ver el
 *              precio total saltando mientras se arrastra un control
 *              invita a jugar con el número en vez de diseñar la prenda.
 *              Se actualiza después, cuando el usuario suelta.
 *
 * El momento de aprendizaje que vale es el geométrico: que el usuario
 * vea que dos milímetros le agregan medio metro de tela. Esa intuición
 * no la tiene y ninguna otra herramienta se la da. El costo es la
 * consecuencia; la geometría es la causa.
 */
final class ControladorApi
{
    /** Consumo de tela. Rápido: no toca el motor de costos. */
    public function consumo(): void
    {
        Csrf::exigirEnApi();

        $peticion = $this->cuerpo();
        $contexto = $this->contexto((int) ($peticion['referencia_id'] ?? 0));

        if ($contexto === null) {
            $this->responder(['ok' => false, 'error' => 'Referencia no encontrada.'], 404);
        }

        $medidas = $this->sanearMedidas($contexto, (array) ($peticion['medidas'] ?? []));

        try {
            $parametros = $contexto->parametrosPorRol();
        } catch (\RuntimeException $e) {
            $this->responder(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        $telas    = [];
        $porTalla = [];
        $unidades = 0;

        foreach ($contexto->tallasDelLote() as $fila) {
            $talla    = $fila['talla'];
            $cantidad = $fila['cantidad'];
            $unidades += $cantidad;

            $medidasTalla = $contexto->medidasPorTalla($medidas)[$talla] ?? $medidas;

            try {
                // Sin análisis de umbrales: las marcas del control son
                // fijas y se calcularon al cargar la página.
                $resultado = $contexto->motorConsumo($medidasTalla)
                    ->calcular($parametros, $cantidad, $talla, false);
            } catch (\Throwable $e) {
                $this->responder([
                    'ok'    => false,
                    'error' => $e->getMessage(),
                    'talla' => $talla,
                ], 422);
            }

            $detalle = [];

            foreach ($resultado->roles() as $rol) {
                $tela = $resultado->tela($rol);

                $telas[$rol]['metros'] = ($telas[$rol]['metros'] ?? 0) + $tela->metrosFinal;
                $detalle[$rol] = [
                    'metros'           => round($tela->metrosFinal, 3),
                    'metros_por_unidad' => round($tela->metrosPorUnidad(), 3),
                    'piezas_por_fila'  => array_map(
                        static fn ($p): array => [
                            'clave'           => $p->clave,
                            'nombre'          => $p->nombre,
                            'piezas_por_fila' => $p->piezasPorFila,
                            'filas'           => $p->filas,
                        ],
                        $tela->piezas
                    ),
                ];
            }

            $porTalla[] = [
                'talla'    => $talla,
                'cantidad' => $cantidad,
                'telas'    => $detalle,
            ];
        }

        $resumen = [];

        foreach ($telas as $rol => $datos) {
            $resumen[$rol] = [
                'metros'            => round($datos['metros'], 2),
                'metros_por_unidad' => $unidades > 0 ? round($datos['metros'] / $unidades, 3) : 0.0,
                'ancho_cm'          => $contexto->anchoTela($rol),
                'nombre'            => $contexto->nombreTela($rol),
            ];
        }

        $this->responder([
            'ok'          => true,
            'unidades'    => $unidades,
            'curva_vacia' => $contexto->curvaVacia,
            'telas'       => $resumen,
            'por_talla'   => $porTalla,
        ]);
    }

    /** Costo del lote. Más pesado: se pide cuando el usuario suelta el control. */
    public function costo(): void
    {
        Csrf::exigirEnApi();

        $peticion = $this->cuerpo();
        $contexto = $this->contexto((int) ($peticion['referencia_id'] ?? 0));

        if ($contexto === null) {
            $this->responder(['ok' => false, 'error' => 'Referencia no encontrada.'], 404);
        }

        $medidas = $this->sanearMedidas($contexto, (array) ($peticion['medidas'] ?? []));

        try {
            $resultado = $contexto->motorCostos()->calcular(
                $contexto->piezas(),
                $contexto->medidasPorTalla($medidas),
                $contexto->curva(),
                $contexto->parametrosPorRol()
            );
        } catch (\Throwable $e) {
            $this->responder(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        $tallas = [];

        foreach ($resultado->tallas as $talla => $costo) {
            $tallas[] = [
                'talla'          => $talla,
                'cantidad'       => $costo->cantidad,
                'costo_unitario' => round($costo->costoUnitario),
                'costo_tela'     => round($costo->costoTelaUnitario),
                'precio'         => round($costo->precioSugerido),
            ];
        }

        $this->responder([
            'ok'                 => true,
            'costo_promedio'     => round($resultado->costoPromedioPonderado),
            'precio_sugerido'    => round($resultado->precioSugeridoPromedio),
            'inversion_total'    => round($resultado->inversionTotal),
            'margen_pct'         => $resultado->margenObjetivoPct,
            'proporcion_estimada' => round($resultado->proporcionEstimada(), 4),
            'tallas'             => $tallas,
        ]);
    }

    // -----------------------------------------------------------------
    // Auxiliares
    // -----------------------------------------------------------------

    private function contexto(int $referenciaId): ?ContextoReferencia
    {
        if ($referenciaId <= 0) {
            return null;
        }

        // El contexto se carga acotado por la marca de la sesión: pedir
        // el id de otra marca devuelve null igual que si no existiera.
        return ContextoReferencia::cargar(Sesion::marcaId(), $referenciaId);
    }

    /** @return array<string, mixed> */
    private function cuerpo(): array
    {
        $crudo = file_get_contents('php://input');

        if ($crudo === false || $crudo === '') {
            return $_POST;
        }

        $datos = json_decode($crudo, true);

        return is_array($datos) ? $datos : $_POST;
    }

    /**
     * Solo se aceptan las medidas que el tipo de prenda declara, y solo
     * con valores positivos. Lo que llegue de más se descarta; lo que
     * falte se toma de la referencia guardada.
     *
     * @param array<string, mixed> $recibidas
     * @return array<string, float>
     */
    private function sanearMedidas(ContextoReferencia $contexto, array $recibidas): array
    {
        $limpias = [];

        foreach ($contexto->medidasBase() as $medida => $guardada) {
            $valor = isset($recibidas[$medida]) ? (float) $recibidas[$medida] : $guardada;
            $limpias[$medida] = $valor > 0 ? $valor : $guardada;
        }

        return $limpias;
    }

    /** @param array<string, mixed> $datos */
    private function responder(array $datos, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
