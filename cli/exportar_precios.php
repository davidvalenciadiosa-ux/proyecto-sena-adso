<?php

declare(strict_types=1);

/**
 * MOLDE — Exporta todo el espacio de opciones a JSON, para la landing.
 *
 *     C:\xampp\php\php.exe cli\exportar_precios.php > precios.json
 *
 * ---------------------------------------------------------------------
 * POR QUÉ ESTE ARCHIVO Y NO UN MOTOR EN JAVASCRIPT
 * ---------------------------------------------------------------------
 * La landing es un sitio estático: no hay PHP detrás, así que el
 * configurador 3D no puede llamar al motor. Quedaban dos caminos.
 *
 * El primero era reescribir el motor en JavaScript. Eso deja dos
 * implementaciones de la misma verdad, que se separan en cuanto alguien
 * toque una y no la otra — y el proyecto entero existe para decir que el
 * costo se calcula de una sola forma.
 *
 * El segundo, este: recorrer TODAS las combinaciones con el motor real y
 * dejar el resultado escrito. La landing no calcula nada; lee. Sigue
 * habiendo una sola implementación, y el JSON es su fotografía. Cuando
 * el motor cambie, este archivo se vuelve a correr.
 *
 * Es una tabla, sí. Pero no es una tabla de recargos: nadie decidió que
 * el bolsillo cuesta $1.200 más. Cada celda salió de trazar las piezas
 * sobre el rollo. Por eso los saltos siguen ahí, y por eso el mismo
 * cambio vale distinto según la tela.
 *
 * El motor devuelve la curva de escala completa en una sola llamada, así
 * que son 1.080 costeos y no 5.400.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Servicio\Disenador;

$dis      = new Disenador();
$catalogo = $dis->catalogo();
$prendas  = $catalogo['prenda']['opciones'];

/** Las cantidades que el motor recorre en la curva de escala. */
$cantidades = $catalogo['cantidades'];

$salida = [
    'generado'   => date('c'),
    'margen_pct' => $catalogo['margen_pct'],
    'cantidades' => array_values($cantidades),
    'curva'      => $catalogo['curva'],
    'prendas'    => [],
    'precios'    => [],
];

$errores = 0;
$hechos  = 0;

foreach ($prendas as $prendaClave => $_meta) {
    $base   = $dis->porDefecto($prendaClave);
    $meta   = $dis->prenda($base);
    $grupos = $dis->gruposDe($meta);

    // Los grupos que de verdad tiene esta prenda, con sus opciones. Un
    // hoodie no pregunta por manga, así que su espacio es más pequeño.
    $ejes = [];

    foreach ($grupos as $clave => $grupo) {
        if ($clave === 'prenda') {
            continue;
        }
        $ejes[$clave] = array_keys($grupo['opciones']);
    }

    $salida['prendas'][$prendaClave] = [
        'nombre'  => $meta['nombre'] ?? $prendaClave,
        'grupos'  => array_map(
            static fn (array $g): array => [
                'titulo'   => $g['titulo'],
                'ayuda'    => $g['ayuda'] ?? null,
                'defecto'  => $g['defecto'],
                'opciones' => array_map(
                    static fn (array $o): array => [
                        'nombre'  => $o['nombre'],
                        'detalle' => $o['detalle'] ?? null,
                        'medidas' => $o['medidas'] ?? null,
                    ],
                    $g['opciones']
                ),
            ],
            array_diff_key($grupos, ['prenda' => 1])
        ),
    ];

    // --- El producto cartesiano de los ejes ---------------------------
    $combos = [[]];

    foreach ($ejes as $eje => $opciones) {
        $siguiente = [];
        foreach ($combos as $parcial) {
            foreach ($opciones as $opcion) {
                $siguiente[] = $parcial + [$eje => $opcion];
            }
        }
        $combos = $siguiente;
    }

    foreach ($combos as $combo) {
        $elecciones = array_merge($base, $combo, ['prenda' => $prendaClave]);

        try {
            $r = $dis->calcular($elecciones);
        } catch (\Throwable $e) {
            fwrite(STDERR, "  ! {$prendaClave} " . json_encode($combo) . ': ' . $e->getMessage() . PHP_EOL);
            $errores++;
            continue;
        }

        $clave = clave($prendaClave, $ejes, $combo);

        // Un punto por cantidad: [costo unitario, metros por unidad].
        // El precio sugerido no se guarda porque es costo × margen y
        // guardarlo sería invitar a que los dos se separen.
        $puntos = [];

        foreach ($r['escala'] as $punto) {
            $puntos[] = [
                round($punto->costoUnitario),
                round(array_sum($punto->metrosPorUnidad), 3),
            ];
        }

        /** @var \Trazo\Motor\ResultadoCosto $costeo */
        $costeo = $r['costeo'];

        // El costo talla por talla, al lote por defecto. Es lo que hace
        // visible que vender todas al mismo precio no es neutro.
        $tallas = [];

        foreach ($costeo->tallas as $t) {
            $tallas[$t->talla] = round($t->costoUnitario);
        }

        $salida['precios'][$clave] = [
            'p' => $puntos,
            't' => $tallas,
            'x' => round($costeo->perdidaPorPrecioUnico()),
            'm' => array_map(static fn ($v): float => round((float) $v, 2), $r['medidas']),
            'a' => $r['ancho_cm'],
        ];

        $hechos++;
    }
}

/**
 * La clave de una combinación: los valores de los ejes en el orden en
 * que la prenda los declara, separados por «|». El orden viene del
 * catálogo, no de este archivo, para que la landing pueda reconstruirlo
 * leyendo el mismo JSON.
 *
 * @param array<string, list<string|int>> $ejes
 * @param array<string, string|int>       $combo
 */
function clave(string $prenda, array $ejes, array $combo): string
{
    $partes = [$prenda];

    foreach (array_keys($ejes) as $eje) {
        $partes[] = (string) $combo[$eje];
    }

    return implode('|', $partes);
}

$salida['orden'] = [];

foreach ($prendas as $prendaClave => $_) {
    $base   = $dis->porDefecto($prendaClave);
    $grupos = $dis->gruposDe($dis->prenda($base));
    unset($grupos['prenda']);
    $salida['orden'][$prendaClave] = array_keys($grupos);
}

fwrite(STDERR, sprintf("  %d combinaciones · %d errores%s", $hechos, $errores, PHP_EOL));

echo json_encode($salida, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
