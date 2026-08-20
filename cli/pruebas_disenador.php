<?php

declare(strict_types=1);

/**
 * TRAZO — Pruebas del diseñador público.
 *
 *     C:\xampp\php\php.exe cli\pruebas_disenador.php
 *
 * Lo que se verifica no es que "calcule": eso ya lo prueban las suites
 * de los motores. Lo que se verifica es que el diseñador TRADUZCA bien —
 * que elegir «oversize» de verdad reconstruya la prenda y vuelva a
 * trazarla, en vez de sumar un recargo de una tabla.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Servicio\Disenador;

$total = 0; $fallos = 0;

function seccion(string $t): void { echo PHP_EOL . $t . PHP_EOL . str_repeat('=', 72) . PHP_EOL; }
function cierto(string $t, bool $c, string $d = ''): void {
    global $total, $fallos; $total++; if (!$c) { $fallos++; }
    printf("  %-7s %-48s %s%s", $c ? '[ OK ]' : '[FALLA]', $t, $d, PHP_EOL);
}

echo str_repeat('=', 72) . PHP_EOL . 'TRAZO · Pruebas del diseñador público' . PHP_EOL . str_repeat('=', 72) . PHP_EOL;

$d    = new Disenador();
$base = $d->porDefecto();

$costo = static function (array $cambios) use ($d, $base): array {
    $r = $d->calcular($d->sanear(array_merge($base, $cambios)));
    return [
        'costo'  => $r['costeo']->costoPromedioPonderado,
        'metros' => array_sum($r['costeo']->metrosPorRol) / $r['cantidad'],
        'piezas' => $r['piezas'],
        'medidas' => $r['medidas'],
    ];
};

seccion('1 · Las elecciones cambian la PRENDA, no solo el precio');

$normal   = $costo([]);
$oversize = $costo(['corte' => 'oversize']);
$larga    = $costo(['manga' => 'larga']);
$bolsillo = $costo(['bolsillo' => 'si']);

cierto('«oversize» ensancha el pecho de verdad',
    $oversize['medidas']['ancho_pecho'] > $normal['medidas']['ancho_pecho'],
    $normal['medidas']['ancho_pecho'] . ' cm -> ' . $oversize['medidas']['ancho_pecho'] . ' cm');

cierto('«manga larga» alarga la manga de verdad',
    $larga['medidas']['largo_manga'] > $normal['medidas']['largo_manga'],
    $normal['medidas']['largo_manga'] . ' cm -> ' . $larga['medidas']['largo_manga'] . ' cm');

cierto('«con bolsillo» añade una PIEZA al patrón',
    in_array('bolsillo', $bolsillo['piezas'], true)
    && !in_array('bolsillo', $normal['piezas'], true),
    implode(', ', $bolsillo['piezas']));

cierto('«sin manga» quita la pieza de manga',
    !in_array('manga', $costo(['manga' => 'sisa'])['piezas'], true));

seccion('2 · El precio sale de la tela, no de un recargo fijo');

cierto('más tela cuesta más', $larga['metros'] > $normal['metros'],
    round($normal['metros'], 2) . ' m -> ' . round($larga['metros'], 2) . ' m');
cierto('el bolsillo gasta tela', $bolsillo['metros'] > $normal['metros'],
    '+' . round(($bolsillo['metros'] - $normal['metros']) * 100) . ' cm por prenda');

// La prueba de fuego: el MISMO cambio cuesta distinto según el rollo.
$anchoNormal  = $costo(['corte' => 'oversize', 'tela' => 1]);
$anchoAngosto = $costo(['corte' => 'oversize', 'tela' => 2]);

$saltoAngosto = $anchoAngosto['metros'] / $costo(['tela' => 2])['metros'] - 1;
$saltoNormal  = $anchoNormal['metros'] / $normal['metros'] - 1;

printf('%s    rollo de 1,50 m: pasar a oversize sube la tela %+.1f %%%s', PHP_EOL, $saltoNormal * 100, PHP_EOL);
printf('    rollo de 1,20 m: el mismo cambio la sube %+.1f %%%s%s', $saltoAngosto * 100, PHP_EOL, PHP_EOL);

cierto('el mismo cambio cuesta MUY distinto según el rollo',
    $saltoAngosto > $saltoNormal * 4,
    'una tabla de recargos no puede representar esto');

seccion('3 · Los costos fijos se reparten (la lección del sistema)');

$pocas   = $costo(['decoracion' => 'bordado', 'cantidad' => 10]);
$muchas  = $costo(['decoracion' => 'bordado', 'cantidad' => 200]);

cierto('bordar 10 sale mucho más caro por prenda que bordar 200',
    $pocas['costo'] > $muchas['costo'] * 1.4,
    '$' . number_format($pocas['costo'], 0, ',', '.') . ' vs $' . number_format($muchas['costo'], 0, ',', '.'));

$dtfPocas = $costo(['decoracion' => 'dtf', 'cantidad' => 10]);
cierto('en cantidades pequeñas el DTF le gana a la serigrafía',
    $dtfPocas['costo'] < $costo(['decoracion' => 'serigrafia', 'cantidad' => 10])['costo'],
    'porque no cobra montaje');

seccion('4 · Nada de lo que llegue del navegador se cuela');

$sucio = $d->sanear([
    'corte' => 'inventado', 'largo' => '<script>', 'manga' => '../../etc',
    'bolsillo' => 1, 'decoracion' => 'DROP TABLE', 'tela' => 9999, 'cantidad' => 999999,
]);

cierto('una opción inventada cae al valor por defecto', $sucio['corte'] === 'normal');
cierto('una tela inexistente cae al valor por defecto', $sucio['tela'] === 1);
cierto('una cantidad fuera del catálogo cae al defecto', $sucio['cantidad'] === 50);
cierto('todo lo saneado es calculable', $d->calcular($sucio)['costeo']->cuadra());

seccion('5 · La curva de tallas se reparte sola y exacta');

foreach ([10, 25, 50, 100, 200] as $n) {
    cierto("reparto exacto de {$n} unidades",
        array_sum($d->curvaDeTallas($n)) === $n,
        implode(' + ', array_map(
            static fn ($t, $c): string => "{$t}:{$c}",
            array_keys($d->curvaDeTallas($n)),
            $d->curvaDeTallas($n)
        )));
}

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL; exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL; exit(1);
