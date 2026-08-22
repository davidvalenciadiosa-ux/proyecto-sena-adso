<?php

declare(strict_types=1);

/**
 * MOLDE — Exporta el modelo completo de costeo para el diseñador web.
 *
 *     C:\xampp\php\php.exe cli\exportar_disenador.php > disenador.json
 *
 * ---------------------------------------------------------------------
 * POR QUÉ ESTE ARCHIVO EXISTE Y EN QUÉ SE DIFERENCIA DEL OTRO
 * ---------------------------------------------------------------------
 * `exportar_precios.php` recorre las 1.080 combinaciones con nombre y
 * escribe el resultado. Sirve mientras las respuestas sean botones.
 *
 * El diseñador deja estirar la prenda con la mano: el ancho de pecho
 * puede quedar en 54,3 cm, que no es ninguna de las cuatro opciones. Una
 * tabla de combinaciones no puede responder eso.
 *
 * Así que aquí se exporta el MODELO, no sus respuestas: las piezas con
 * su fórmula, los parámetros del tendido, los precios del catálogo y la
 * forma de cobrar de cada insumo. El navegador reconstruye el cálculo.
 *
 * Eso es una segunda implementación de la misma verdad, que es
 * exactamente lo que este proyecto evita. Se acepta bajo una condición
 * que la vuelve verificable en vez de creíble: el archivo incluye un
 * juego de REFERENCIA con los costeos que hizo el motor de verdad, y el
 * espejo de JavaScript se comprueba contra él celda por celda antes de
 * cada publicación (scripts/verificar-espejo.mts). Si el espejo se
 * separa del motor, el build falla.
 *
 * El cálculo espejado es corto y aritmético a propósito:
 *
 *     mm       = round(cm * 10)                     entero
 *     porFila  = intdiv(anchoUtilMm, anchoPiezaMm)  <- aquí está el escalón
 *     filas    = ceil(cantidadTotal / porFila)
 *     largoMm  = filas * altoMm
 *     metros   = ΣlargoMm/1000 / eficiencia * (1 + merma/100) * calibración
 *
 * No hay ninguna regla de negocio ahí: es geometría con división entera.
 * Las reglas —qué insumo, con qué margen, cómo se cobra el montaje—
 * viajan como datos desde el catálogo, no como código.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Motor\InsumoCosteable;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Repositorio\RepositorioInsumos;
use Trazo\Servicio\Disenador;

$dis      = new Disenador();
$catalogo = $dis->catalogo();
$repoCat  = new RepositorioCatalogo();
$repoIns  = new RepositorioInsumos();

$salida = [
    'generado'   => date('c'),
    'margen_pct' => (float) $catalogo['margen_pct'],
    'cantidades' => array_values($catalogo['cantidades']),
    'curva'      => $catalogo['curva'],
    'prendas'    => [],
    'insumos'    => [],
    'referencia' => [],
];

// ---------------------------------------------------------------------
// Los insumos que puede tocar el diseñador, con su forma de cobrar.
// ---------------------------------------------------------------------
$idsInsumos = [];

foreach ($catalogo['prenda']['opciones'] as $p) {
    foreach ($p['telas'] as $t) {
        $idsInsumos[] = (int) $t;
    }
    foreach ($p['roles_fijos'] ?? [] as $id) {
        $idsInsumos[] = (int) $id;
    }
}

foreach (array_keys($catalogo['siempre']) as $id) {
    $idsInsumos[] = (int) $id;
}

foreach ($catalogo['decoracion']['opciones'] as $o) {
    if (isset($o['insumo'])) {
        $idsInsumos[] = (int) $o['insumo'];
    }
}

// marca_id 0: nadie ha confirmado ningún precio, así que todo sale
// marcado como estimado. Es lo honesto para una superficie pública.
$resueltos = $repoIns->porIds(0, array_values(array_unique($idsInsumos)));

foreach ($resueltos as $id => $ins) {
    $c = $ins->aInsumoCosteable();

    $salida['insumos'][$id] = [
        'nombre'    => $c->nombre,
        'cobro'     => $c->tipoCobro,
        'precio'    => $c->precio,
        'venta'     => $c->unidadVenta,
        'minimo'    => $c->minimoCompra,
        'montaje'   => $c->costoMontaje,
        'ancho_cm'  => $c->anchoTelaCm,
        'gramaje'   => $c->gramajeGM2,
        'estimado'  => $c->precioEsEstimado,
    ];
}

// ---------------------------------------------------------------------
// Cada prenda: sus preguntas, sus piezas con fórmula, y qué medidas se
// pueden estirar con la mano y hasta dónde.
// ---------------------------------------------------------------------
$orillo = (float) \Trazo\Nucleo\Parametros::numero('orillo_cm');

foreach ($catalogo['prenda']['opciones'] as $prendaClave => $_) {
    $base   = $dis->porDefecto($prendaClave);
    $meta   = $dis->prenda($base);
    $grupos = $dis->gruposDe($meta);
    unset($grupos['prenda']);

    $tipoId = (int) $meta['tipo_prenda_id'];

    // Los rangos estirables salen de las opciones declaradas, con algo de
    // margen a cada lado: si «ajustada» son 48 cm y «oversize» 60, se
    // deja estirar entre 44 y 66. Inventar un rango a mano sería meter
    // un número que nadie puede rastrear hasta el catálogo.
    $rangos = [];

    foreach ($grupos as $g) {
        foreach ($g['opciones'] as $o) {
            foreach ($o['medidas'] ?? [] as $medida => $valor) {
                $rangos[$medida]['min'] = min($rangos[$medida]['min'] ?? INF, (float) $valor);
                $rangos[$medida]['max'] = max($rangos[$medida]['max'] ?? -INF, (float) $valor);
            }
        }
    }

    foreach ($rangos as $medida => $r) {
        $holgura = max(2.0, ($r['max'] - $r['min']) * 0.35);
        $rangos[$medida] = [
            'min' => round($r['min'] - $holgura, 1),
            'max' => round($r['max'] + $holgura, 1),
        ];
    }

    $salida['prendas'][$prendaClave] = [
        'nombre'      => $meta['nombre'] ?? $prendaClave,
        'tipo_id'     => $tipoId,
        'piezas'      => $repoCat->piezas($tipoId),
        'medidas'     => $repoCat->medidasBase($tipoId),
        'roles_fijos' => $meta['roles_fijos'] ?? [],
        'telas'       => array_values($meta['telas']),
        'confeccion'  => $meta['confeccion'],
        'siempre'     => $catalogo['siempre'],
        'deltas'      => $repoCat->deltasPorTalla($tipoId),
        'rangos'      => $rangos,
        'orden'       => array_keys($grupos),
        'grupos'      => array_map(
            static fn (array $g): array => [
                'titulo'   => $g['titulo'],
                'ayuda'    => $g['ayuda'] ?? null,
                'defecto'  => $g['defecto'],
                'opciones' => array_map(
                    static fn (array $o): array => [
                        'nombre'      => $o['nombre'],
                        'detalle'     => $o['detalle'] ?? null,
                        'medidas'     => $o['medidas'] ?? null,
                        'piezas'      => $o['piezas'] ?? null,
                        'sin_piezas'  => $o['sin_piezas'] ?? null,
                        'insumo'      => $o['insumo'] ?? null,
                    ],
                    $g['opciones']
                ),
            ],
            $grupos
        ),
    ];
}

// ---------------------------------------------------------------------
// Parámetros del tendido: iguales para todos los roles salvo el ancho,
// que sale de la tela. Van explícitos y no como constantes en el
// JavaScript, para que cambiarlos aquí baste.
// ---------------------------------------------------------------------
$salida['trazo'] = [
    'orillo_cm'   => $orillo,
    'eficiencia'  => 0.85,
    'merma_pct'   => 10.0,
    'calibracion' => 1.0,
];

// ---------------------------------------------------------------------
// El juego de referencia. Todas las combinaciones con nombre, costeadas
// por el motor de verdad. Es contra esto que se comprueba el espejo.
// ---------------------------------------------------------------------
$hechas = 0;

foreach ($catalogo['prenda']['opciones'] as $prendaClave => $_) {
    $base  = $dis->porDefecto($prendaClave);
    $ejes  = [];

    foreach ($salida['prendas'][$prendaClave]['orden'] as $g) {
        $ejes[$g] = array_keys($salida['prendas'][$prendaClave]['grupos'][$g]['opciones']);
    }

    $combos = [[]];

    foreach ($ejes as $eje => $opciones) {
        $sig = [];
        foreach ($combos as $parcial) {
            foreach ($opciones as $op) {
                $sig[] = $parcial + [$eje => $op];
            }
        }
        $combos = $sig;
    }

    foreach ($combos as $combo) {
        $elecciones = array_merge($base, $combo, ['prenda' => $prendaClave]);

        foreach ($catalogo['cantidades'] as $i => $cantidad) {
            $elecciones['cantidad'] = $cantidad;

            try {
                $r = $dis->calcular($elecciones);
            } catch (\Throwable $e) {
                fwrite(STDERR, '  ! ' . $e->getMessage() . PHP_EOL);
                continue 2;
            }

            $clave = implode('|', array_merge(
                [$prendaClave],
                array_map(static fn (string $g): string => (string) $combo[$g], array_keys($ejes)),
                [(string) $cantidad]
            ));

            /** @var \Trazo\Motor\ResultadoCosto $c */
            $c = $r['costeo'];

            $salida['referencia'][$clave] = [
                'metros' => round(array_sum($c->metrosPorRol), 6),
                'costo'  => round($c->costoPromedioPonderado, 6),
                'tallas' => array_map(
                    static fn ($t): float => round($t->costoUnitario, 6),
                    $c->tallas
                ),
            ];

            $hechas++;
        }
    }
}

fwrite(STDERR, sprintf("  %d costeos de referencia%s", $hechas, PHP_EOL));

echo json_encode($salida, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
