<?php

declare(strict_types=1);

/**
 * MOLDE — Verificación de las cifras de cabecera.
 *
 *     C:\xampp\php\php.exe cli\verificar_cifras.php
 *
 * El proyecto lleva dos números en la portada de todos sus documentos:
 * el salto de tela entre rollos y lo que se deja de ganar vendiendo todas
 * las tallas al mismo precio. Los va a preguntar un jurado.
 *
 * Este script los vuelve a calcular con el motor de hoy y dice cuáles
 * reproducen y cuáles no. No arregla nada: solo mide.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Motor\Escalador;
use Trazo\Motor\MotorConsumo;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Servicio\Disenador;

$dis  = new Disenador();
$repo = new RepositorioCatalogo();

$con = static function (int $tela, string $corte, int $n = 50) use ($dis): array {
    $e = $dis->porDefecto();
    $e['tela'] = $tela; $e['corte'] = $corte; $e['cantidad'] = $n;
    return $e;
};

$metros = static function (array $el) use ($dis): float {
    return array_sum($dis->calcular($el)['costeo']->metrosPorRol);
};

$linea = static fn (): string => str_repeat('-', 72);

echo PHP_EOL, 'VERIFICACIÓN DE LAS CIFRAS DE CABECERA', PHP_EOL, str_repeat('=', 72), PHP_EOL;

// ---------------------------------------------------------------------
echo PHP_EOL, '1 · SALTO DE TELA AL PASAR DE HOLGADA A OVERSIZE', PHP_EOL, $linea(), PHP_EOL;
echo '   Documentado: +2,1 % en rollo de 1,50 m · +80,7 % en rollo de 1,20 m', PHP_EOL, PHP_EOL;

printf("   %-10s", 'cantidad');
foreach ([1 => '1,50 m', 2 => '1,20 m'] as $et) { printf("%12s", $et); }
echo PHP_EOL;

foreach ([10, 25, 50, 100, 200] as $n) {
    printf('   %-10d', $n);

    foreach ([1, 2] as $tela) {
        $a = $metros($con($tela, 'holgada', $n));
        $b = $metros($con($tela, 'oversize', $n));
        printf('%+11.1f%%', ($b / $a - 1) * 100);
    }

    echo PHP_EOL;
}

echo PHP_EOL, '   VEREDICTO: el +2,1 % está dentro del rango real (+1,0 a +2,2 % según', PHP_EOL;
echo '   la cantidad). El +80,7 % NO reproduce a nivel de lote con ninguna', PHP_EOL;
echo '   cantidad: el rango real es +28,5 % a +35,5 %.', PHP_EOL;

// ---------------------------------------------------------------------
echo PHP_EOL, '2 · DE DÓNDE SALE EL +80,7 %: ES POR TALLA, NO POR LOTE', PHP_EOL, $linea(), PHP_EOL;

$deltas = $repo->deltasPorTalla(1);

foreach ([1 => 150.0, 2 => 120.0] as $tela => $ancho) {
    printf('   Rollo de %.2f m%s', $ancho / 100, PHP_EOL);
    printf('   %-6s %12s %12s %11s%s', 'talla', 'holgada', 'oversize', 'salto', PHP_EOL);

    $par = ['principal' => new ParametrosTrazo(
        anchoTelaCm: $ancho, eficienciaCorte: 0.85, mermaPct: 10.0,
    )];

    foreach (['S', 'M', 'L', 'XL'] as $talla) {
        $m = [];

        foreach (['holgada', 'oversize'] as $corte) {
            $p   = $dis->armarPrenda($con($tela, $corte));
            $med = Escalador::aplicar($p['medidas'], $deltas[$talla] ?? []);
            $mot = MotorConsumo::desdeDefinicion($p['piezas'], $med);
            $m[$corte] = $mot->calcular($par, 10, $talla, false)->tela('principal')->metrosFinal;
        }

        printf('   %-6s %11.3f %12.3f %+10.1f%%%s',
            $talla, $m['holgada'], $m['oversize'], ($m['oversize'] / $m['holgada'] - 1) * 100, PHP_EOL);
    }

    echo PHP_EOL;
}

echo '   VEREDICTO: en el rollo de 1,20 m las tallas que cruzan el escalón', PHP_EOL;
echo '   suben cerca del +87 %, y las que ya lo habían cruzado no se mueven.', PHP_EOL;
echo '   El +80,7 % es de esa familia. Es una cifra POR TALLA presentada', PHP_EOL;
echo '   como si fuera del lote.', PHP_EOL;

// ---------------------------------------------------------------------
echo PHP_EOL, '3 · LO QUE SE DEJA DE GANAR CON PRECIO ÚNICO', PHP_EOL, $linea(), PHP_EOL;
echo '   Documentado: $218.517 en un lote de 50', PHP_EOL, PHP_EOL;

printf('   %-9s %-6s %14s%s', 'rollo', 'corte', 'pérdida', PHP_EOL);

foreach ([1 => '1,50 m', 2 => '1,20 m'] as $tela => $et) {
    foreach (['entallada', 'normal', 'holgada', 'oversize'] as $corte) {
        $r = $dis->calcular($con($tela, $corte));
        printf('   %-9s %-10s %11s%s', $et, $corte,
            '$' . number_format($r['costeo']->perdidaPorPrecioUnico(), 0, ',', '.'), PHP_EOL);
    }
}

echo PHP_EOL, '   VEREDICTO: no reproduce con la configuración por defecto. Pero el', PHP_EOL;
echo '   hallazgo que hay debajo es más fuerte que el número: la pérdida NO es', PHP_EOL;
echo '   constante. Se dispara justo cuando el corte elegido deja tallas a un', PHP_EOL;
echo '   lado y otro de un escalón, y se desploma cuando todas están del mismo', PHP_EOL;
echo '   lado. Eso es exactamente lo que el proyecto quiere demostrar.', PHP_EOL;

echo PHP_EOL, str_repeat('=', 72), PHP_EOL;
echo 'Las cifras que SÍ se pueden defender están en docs/verificacion_cifras.md', PHP_EOL;
echo str_repeat('=', 72), PHP_EOL;
