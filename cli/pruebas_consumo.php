<?php

declare(strict_types=1);

/**
 * TRAZO — Pruebas del motor de consumo (fase 1).
 *
 *     C:\xampp\php\php.exe cli\pruebas_consumo.php
 *
 * ---------------------------------------------------------------------
 * MÉTODO
 * ---------------------------------------------------------------------
 * La prueba de correctitud es un CASO SINTÉTICO con dimensiones
 * escogidas para que toda la cadena de cálculo dé números redondos y se
 * pueda verificar a mano en una hoja de papel. Si el motor no coincide
 * con la cuenta a lápiz, el motor está mal.
 *
 * NO se usa una ficha técnica real como prueba de correctitud: de una
 * producción que todavía no se ha hecho solo se tiene un consumo
 * ESTIMADO, y comparar una estimación contra otra estimación no
 * demuestra nada. La ficha real se usa al final, aparte, como prueba de
 * sensatez: sirve para detectar que el motor devuelva un disparate, no
 * para validar que acierte.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Motor\AvisoUmbral;
use Trazo\Motor\Escalador;
use Trazo\Motor\ExcepcionConsumo;
use Trazo\Motor\MotorConsumo;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Nucleo\BaseDatos;

// =====================================================================
// Microbanco de pruebas
// =====================================================================

$total = 0;
$fallos = 0;

function seccion(string $texto): void
{
    echo PHP_EOL . $texto . PHP_EOL . str_repeat('=', 72) . PHP_EOL;
}

function subseccion(string $texto): void
{
    echo PHP_EOL . '  ' . $texto . PHP_EOL . '  ' . str_repeat('-', 68) . PHP_EOL;
}

/** Compara dos números con tolerancia (los flotantes nunca son exactos). */
function igual(string $titulo, float|int $obtenido, float|int $esperado, float $tolerancia = 0.0005): void
{
    global $total, $fallos;
    $total++;

    $ok = abs((float) $obtenido - (float) $esperado) <= $tolerancia;

    if (!$ok) {
        $fallos++;
    }

    printf(
        "  %-7s %-46s esperado %-12s obtenido %s%s",
        $ok ? '[ OK ]' : '[FALLA]',
        $titulo,
        rtrim(rtrim(number_format((float) $esperado, 4, '.', ''), '0'), '.'),
        rtrim(rtrim(number_format((float) $obtenido, 4, '.', ''), '0'), '.'),
        PHP_EOL
    );
}

function cierto(string $titulo, bool $condicion, string $detalle = ''): void
{
    global $total, $fallos;
    $total++;

    if (!$condicion) {
        $fallos++;
    }

    printf("  %-7s %-46s %s%s", $condicion ? '[ OK ]' : '[FALLA]', $titulo, $detalle, PHP_EOL);
}

function entreRango(string $titulo, float $valor, float $min, float $max): void
{
    global $total, $fallos;
    $total++;

    $ok = $valor >= $min && $valor <= $max;

    if (!$ok) {
        $fallos++;
    }

    printf(
        "  %-7s %-46s rango [%s – %s]  obtenido %s%s",
        $ok ? '[ OK ]' : '[FALLA]',
        $titulo,
        number_format($min, 2, '.', ''),
        number_format($max, 2, '.', ''),
        number_format($valor, 4, '.', ''),
        PHP_EOL
    );
}


// =====================================================================
// CASO DORADO SINTÉTICO
// ---------------------------------------------------------------------
// Todo está elegido para que la cuenta a mano sea trivial.
//
//   Tela:            102 cm de ancho, orillo 2 cm  ->  100 cm útiles
//   Eficiencia:      0.90
//   Merma:           10 %
//   Lote:            10 unidades de una sola talla
//
//   PIEZA     ancho   alto   cant/prenda
//   cuerpo     50      60         2
//   manga      25      40         2
//   cuello    100      10         1
//
//   A LÁPIZ
//   cuerpo:  100 ÷ 50 = 2 por fila · 2×10 = 20 piezas · 20÷2 = 10 filas
//            10 × 60 cm =  600 cm
//   manga:   100 ÷ 25 = 4 por fila · 2×10 = 20 piezas · 20÷4 =  5 filas
//             5 × 40 cm =  200 cm
//   cuello:  100 ÷100 = 1 por fila · 1×10 = 10 piezas · 10÷1 = 10 filas
//            10 × 10 cm =  100 cm
//                                              suma =  900 cm  =  9,00 m
//   brutos:  9,00 ÷ 0,90                            = 10,00 m
//   base:   10,00 × 1,10                            = 11,00 m
//   final:  11,00 × 1,00                            = 11,00 m
//   por prenda: 11,00 ÷ 10                          =  1,10 m
// =====================================================================

/** Medidas del caso sintético, en la "talla base". */
const MEDIDAS_ORO = [
    'ancho_cuerpo'    => 48.0,   // + 2 de holgura ->  50
    'alto_cuerpo'     => 57.0,   // + 3 de holgura ->  60
    'ancho_manga'     => 23.0,   // + 2 de holgura ->  25
    'largo_manga'     => 37.0,   // + 3 de holgura ->  40
    'contorno_cuello' => 100.0,  // + 0 de holgura -> 100
    'alto_cuello'     => 4.0,    // × 2 + 2        ->  10
];

const PIEZAS_ORO = ['piezas' => [
    ['clave' => 'cuerpo', 'nombre' => 'Cuerpo', 'tela' => 'principal', 'cantidad' => 2,
     'ancho' => ['medida' => 'ancho_cuerpo', 'factor' => 1, 'holgura_cm' => 2],
     'alto'  => ['medida' => 'alto_cuerpo',  'factor' => 1, 'holgura_cm' => 3]],

    ['clave' => 'manga', 'nombre' => 'Manga', 'tela' => 'principal', 'cantidad' => 2,
     'ancho' => ['medida' => 'ancho_manga', 'factor' => 1, 'holgura_cm' => 2],
     'alto'  => ['medida' => 'largo_manga', 'factor' => 1, 'holgura_cm' => 3]],

    ['clave' => 'cuello', 'nombre' => 'Cuello', 'tela' => 'principal', 'cantidad' => 1,
     'ancho' => ['medida' => 'contorno_cuello', 'factor' => 1, 'holgura_cm' => 0],
     'alto'  => ['medida' => 'alto_cuello',     'factor' => 2, 'holgura_cm' => 2]],
]];

/** @param array<string,float> $medidas */
function parametrosOro(float $anchoTelaCm = 102.0, float $factorCalibracion = 1.0): ParametrosTrazo
{
    return new ParametrosTrazo(
        anchoTelaCm: $anchoTelaCm,
        eficienciaCorte: 0.90,
        mermaPct: 10.0,
        factorCalibracion: $factorCalibracion,
        orilloCm: 2.0,
        umbralProximidadCm: 3.0,
    );
}


echo str_repeat('=', 72) . PHP_EOL;
echo 'TRAZO · Pruebas del motor de consumo · Fase 1' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;


// ---------------------------------------------------------------------
seccion('PRUEBA 1 · Caso dorado sintético, paso por paso');
// ---------------------------------------------------------------------

$motor     = MotorConsumo::desdeDefinicion(PIEZAS_ORO, MEDIDAS_ORO);
$resultado = $motor->calcular(['principal' => parametrosOro()], 10, 'ÚNICA');
$tela      = $resultado->tela('principal');

$porClave = [];
foreach ($tela->piezas as $p) {
    $porClave[$p->clave] = $p;
}

subseccion('Dimensiones evaluadas desde las medidas');
igual('cuerpo · ancho de pieza (48 + 2)',   $porClave['cuerpo']->anchoPiezaCm, 50);
igual('cuerpo · alto de pieza (57 + 3)',    $porClave['cuerpo']->altoPiezaCm,  60);
igual('manga · ancho de pieza (23 + 2)',    $porClave['manga']->anchoPiezaCm,  25);
igual('manga · alto de pieza (37 + 3)',     $porClave['manga']->altoPiezaCm,   40);
igual('cuello · ancho de pieza (100 + 0)',  $porClave['cuello']->anchoPiezaCm, 100);
igual('cuello · alto de pieza (4 × 2 + 2)', $porClave['cuello']->altoPiezaCm,  10);

subseccion('Encaje en el ancho de tela (100 cm útiles)');
igual('cuerpo · piezas por fila (100 ÷ 50)',  $porClave['cuerpo']->piezasPorFila, 2);
igual('manga · piezas por fila (100 ÷ 25)',   $porClave['manga']->piezasPorFila,  4);
igual('cuello · piezas por fila (100 ÷ 100)', $porClave['cuello']->piezasPorFila, 1);

subseccion('Piezas y filas del lote de 10');
igual('cuerpo · piezas totales (2 × 10)', $porClave['cuerpo']->cantidadTotal, 20);
igual('cuerpo · filas (20 ÷ 2)',          $porClave['cuerpo']->filas,         10);
igual('manga · piezas totales (2 × 10)',  $porClave['manga']->cantidadTotal,  20);
igual('manga · filas (20 ÷ 4)',           $porClave['manga']->filas,           5);
igual('cuello · piezas totales (1 × 10)', $porClave['cuello']->cantidadTotal, 10);
igual('cuello · filas (10 ÷ 1)',          $porClave['cuello']->filas,         10);

subseccion('Longitud consumida por pieza');
igual('cuerpo · largo en cm (10 × 60)', $porClave['cuerpo']->largoCm(), 600);
igual('manga · largo en cm (5 × 40)',   $porClave['manga']->largoCm(),  200);
igual('cuello · largo en cm (10 × 10)', $porClave['cuello']->largoCm(), 100);

subseccion('Totales');
igual('suma geométrica en cm (600+200+100)', $tela->largoTotalMm / 10,   900);
igual('metros geométricos',                  $tela->metrosGeometricos,     9.0);
igual('metros brutos (9,00 ÷ 0,90)',         $tela->metrosBrutos,         10.0);
igual('metros base (10,00 × 1,10)',          $tela->metrosBase,           11.0);
igual('metros finales (11,00 × 1,00)',       $tela->metrosFinal,          11.0);
igual('metros por prenda (11,00 ÷ 10)',      $tela->metrosPorUnidad(),     1.10);


// ---------------------------------------------------------------------
seccion('PRUEBA 2 · La trampa del floor sobre flotantes');
// ---------------------------------------------------------------------

echo '  Con tela de 93,8 cm (91,8 cm útiles) y una pieza de 15,3 cm de ancho,' . PHP_EOL;
echo '  floor(91.8 / 15.3) devuelve 5 en PHP porque la división da 5,99999...' . PHP_EOL;
echo '  La respuesta correcta es 6. Un error del 20 % en esa pieza.' . PHP_EOL . PHP_EOL;

printf("  Referencia · floor(91.8 / 15.3) en PHP = %d%s", (int) floor(91.8 / 15.3), PHP_EOL);
printf("  Referencia · 91.8 / 15.3               = %.20f%s", 91.8 / 15.3, PHP_EOL . PHP_EOL);

$piezaTrampa = ['piezas' => [
    ['clave' => 'trampa', 'nombre' => 'Pieza trampa', 'tela' => 'principal', 'cantidad' => 1,
     'ancho' => ['medida' => 'ancho', 'factor' => 1, 'holgura_cm' => 2],
     'alto'  => ['medida' => 'alto',  'factor' => 1, 'holgura_cm' => 0]],
]];

$motorTrampa = MotorConsumo::desdeDefinicion($piezaTrampa, ['ancho' => 13.3, 'alto' => 10.0]);
$trazoTrampa = $motorTrampa->calcular(
    ['principal' => new ParametrosTrazo(93.8, 1.0, 0.0, 1.0, 2.0, 3.0)],
    12
);

igual('piezas por fila (el motor usa enteros)', $trazoTrampa->tela('principal')->piezas[0]->piezasPorFila, 6);
igual('filas con 12 piezas (12 ÷ 6)',           $trazoTrampa->tela('principal')->piezas[0]->filas,         2);

// Segundo caso de la misma familia.
$motorTrampa2 = MotorConsumo::desdeDefinicion($piezaTrampa, ['ancho' => 25.1, 'alto' => 10.0]);
$trazoTrampa2 = $motorTrampa2->calcular(
    ['principal' => new ParametrosTrazo(83.3, 1.0, 0.0, 1.0, 2.0, 3.0)],
    3
);
printf("%s  Referencia · floor(81.3 / 27.1) en PHP = %d%s", PHP_EOL, (int) floor(81.3 / 27.1), PHP_EOL);
igual('piezas por fila con 81,3 ÷ 27,1', $trazoTrampa2->tela('principal')->piezas[0]->piezasPorFila, 3);


// ---------------------------------------------------------------------
seccion('PRUEBA 3 · La pieza que no cabe en la tela');
// ---------------------------------------------------------------------

$motorNoCabe = MotorConsumo::desdeDefinicion($piezaTrampa, ['ancho' => 99.0, 'alto' => 10.0]);

try {
    $motorNoCabe->calcular(['principal' => parametrosOro()], 10);
    cierto('lanza excepción cuando la pieza no cabe', false, 'no lanzó nada');
} catch (ExcepcionConsumo $e) {
    cierto('lanza excepción cuando la pieza no cabe', true);
    cierto(
        'el mensaje explica qué hacer',
        str_contains($e->getMessage(), 'no cabe') && str_contains($e->getMessage(), 'más ancha'),
        PHP_EOL . '          » ' . $e->getMessage()
    );
}


// ---------------------------------------------------------------------
seccion('PRUEBA 4 · Umbral · aviso de RIESGO');
// ---------------------------------------------------------------------

// El cuerpo mide exactamente 50 cm y en 100 cm útiles caben justo 2.
// Un solo milímetro más y solo cabe 1: su longitud se duplica.
//
//   A LÁPIZ, con el cuerpo a 50,1 cm:
//   cuerpo: 100 ÷ 50,1 = 1 por fila · 20 piezas · 20 filas · 60 cm = 1200 cm
//   manga y cuello no cambian:                          200 + 100 =  300 cm
//                                                    suma total  = 1500 cm
//   base = (15,00 ÷ 0,90) × 1,10 = 18,3333 m
//   variación = 18,3333 ÷ 11,00 − 1 = +0,6667  ->  +66,7 %

$riesgos = $tela->avisosDeRiesgo();
$avisoCuerpo = null;

foreach ($riesgos as $aviso) {
    if ($aviso->piezaClave === 'cuerpo') {
        $avisoCuerpo = $aviso;
    }
}

cierto('emite aviso de riesgo para el cuerpo', $avisoCuerpo instanceof AvisoUmbral);

if ($avisoCuerpo instanceof AvisoUmbral) {
    igual('piezas por fila ahora',                $avisoCuerpo->piezasPorFilaActual,      2);
    igual('piezas por fila si cruza el umbral',   $avisoCuerpo->piezasPorFilaAlternativo, 1);
    igual('ancho de pieza límite (100 ÷ 2)',      $avisoCuerpo->anchoPiezaLimiteCm,      50.0);
    igual('medida límite (50 − 2 de holgura)',    (float) $avisoCuerpo->medidaLimiteCm,  48.0);
    igual('salto de consumo en %',                $avisoCuerpo->variacionPct(),          66.6667, 0.01);
    echo PHP_EOL . '  » ' . $avisoCuerpo->mensaje() . PHP_EOL;
}

// Verificación independiente: se calcula de verdad el escenario cruzado.
$motorCruzado = MotorConsumo::desdeDefinicion(
    PIEZAS_ORO,
    array_merge(MEDIDAS_ORO, ['ancho_cuerpo' => 48.1])
);
$telaCruzada = $motorCruzado->calcular(['principal' => parametrosOro()], 10)->tela('principal');

subseccion('Comprobación directa del escenario cruzado (cuerpo a 50,1 cm)');
igual('cuerpo · piezas por fila',      $telaCruzada->piezas[0]->piezasPorFila, 1);
igual('cuerpo · filas',                $telaCruzada->piezas[0]->filas,        20);
igual('suma geométrica en cm',         $telaCruzada->largoTotalMm / 10,     1500);
igual('metros base',                   $telaCruzada->metrosBase,         18.3333, 0.001);
igual('subida real frente a 11,00 m',  ($telaCruzada->metrosBase / 11.0 - 1) * 100, 66.6667, 0.01);


// ---------------------------------------------------------------------
seccion('PRUEBA 5 · Umbral · aviso de AHORRO');
// ---------------------------------------------------------------------

// Partiendo del escenario malo (cuerpo a 50,1 cm, un solo cuerpo por
// fila), ceder 1 mm devuelve el consumo de 18,3333 m a 11,00 m.
//   variación = 11,00 ÷ 18,3333 − 1 = −0,40  ->  −40,0 %

$ahorros = $telaCruzada->avisosDeAhorro();
$avisoAhorro = null;

foreach ($ahorros as $aviso) {
    if ($aviso->piezaClave === 'cuerpo') {
        $avisoAhorro = $aviso;
    }
}

cierto('emite aviso de ahorro para el cuerpo', $avisoAhorro instanceof AvisoUmbral);

if ($avisoAhorro instanceof AvisoUmbral) {
    igual('piezas por fila ahora',              $avisoAhorro->piezasPorFilaActual,      1);
    igual('piezas por fila si cede',            $avisoAhorro->piezasPorFilaAlternativo, 2);
    igual('centímetros que hay que ceder',      $avisoAhorro->diferenciaCm,           0.1);
    igual('medida a la que hay que bajar',      (float) $avisoAhorro->medidaLimiteCm, 48.0);
    igual('ahorro de consumo en %',             $avisoAhorro->variacionPct(),       -40.0, 0.01);
    echo PHP_EOL . '  » ' . $avisoAhorro->mensaje() . PHP_EOL;
}


// ---------------------------------------------------------------------
seccion('PRUEBA 6 · El lote pequeño consume más por prenda');
// ---------------------------------------------------------------------

// A LÁPIZ, con 1 sola unidad:
//   cuerpo:  2 piezas ÷ 2 por fila = 1 fila × 60 =  60 cm
//   manga:   2 piezas ÷ 4 por fila = 1 fila × 40 =  40 cm
//   cuello:  1 pieza  ÷ 1 por fila = 1 fila × 10 =  10 cm
//                                          suma  = 110 cm = 1,10 m
//   base = (1,10 ÷ 0,90) × 1,10 = 1,34444 m para UNA prenda

$lote1 = $motor->calcular(['principal' => parametrosOro()], 1)->tela('principal');

igual('lote de 1 · suma geométrica en cm', $lote1->largoTotalMm / 10,     110);
igual('lote de 1 · metros por prenda',     $lote1->metrosPorUnidad(),  1.34444, 0.001);
igual('lote de 10 · metros por prenda',    $tela->metrosPorUnidad(),      1.10);

$sobrecosto = ($lote1->metrosPorUnidad() / $tela->metrosPorUnidad() - 1) * 100;
igual('sobrecosto de tela del lote de 1', $sobrecosto, 22.2222, 0.01);
printf(
    '%s  » Producir 1 unidad gasta %.1f %% más tela por prenda que producir 10.%s',
    PHP_EOL,
    $sobrecosto,
    PHP_EOL
);


// ---------------------------------------------------------------------
seccion('PRUEBA 7 · Escalado de tallas no uniforme');
// ---------------------------------------------------------------------

$escaladas = Escalador::aplicar(
    ['ancho_pecho' => 60.0, 'largo_total' => 70.0],
    ['ancho_pecho' => 3.0,  'largo_total' => 2.5]
);

igual('pecho escalado (60 + 3)',   $escaladas['ancho_pecho'], 63.0);
igual('largo escalado (70 + 2,5)', $escaladas['largo_total'], 72.5);

$curva = Escalador::curva(
    ['ancho_pecho' => 60.0, 'largo_total' => 70.0],
    [
        'S'  => ['ancho_pecho' => -3.0, 'largo_total' => -2.0],
        'M'  => ['ancho_pecho' =>  0.0, 'largo_total' =>  0.0],
        'L'  => ['ancho_pecho' =>  3.0, 'largo_total' =>  2.5],
        'XL' => ['ancho_pecho' =>  6.0, 'largo_total' =>  5.0],
    ]
);

igual('curva · S pecho',  $curva['S']['ancho_pecho'],  57.0);
igual('curva · XL pecho', $curva['XL']['ancho_pecho'], 66.0);
igual('curva · L largo (incremento distinto al del pecho)', $curva['L']['largo_total'], 72.5);

try {
    Escalador::aplicar(['ancho_pecho' => 60.0], ['medida_inventada' => 3.0]);
    cierto('rechaza un escalado sobre una medida inexistente', false);
} catch (ExcepcionConsumo) {
    cierto('rechaza un escalado sobre una medida inexistente', true);
}


// ---------------------------------------------------------------------
seccion('PRUEBA 8 · Dos telas con anchos distintos');
// ---------------------------------------------------------------------

// A LÁPIZ, el rib en tela de 52 cm (50 cm útiles):
//   puño: ancho 25 cm  ->  50 ÷ 25 = 2 por fila
//         2 × 10 = 20 piezas ÷ 2 = 10 filas × 10 cm = 100 cm = 1,00 m
//   base = (1,00 ÷ 0,90) × 1,10 = 1,22222 m

$piezasDosTelas = ['piezas' => array_merge(PIEZAS_ORO['piezas'], [
    ['clave' => 'puno', 'nombre' => 'Puño', 'tela' => 'rib', 'cantidad' => 2,
     'ancho' => ['medida' => 'largo_puno', 'factor' => 1, 'holgura_cm' => 2],
     'alto'  => ['medida' => 'alto_puno',  'factor' => 2, 'holgura_cm' => 2]],
])];

$motorDos = MotorConsumo::desdeDefinicion(
    $piezasDosTelas,
    array_merge(MEDIDAS_ORO, ['largo_puno' => 23.0, 'alto_puno' => 4.0])
);

$dos = $motorDos->calcular(
    [
        'principal' => parametrosOro(102.0),
        'rib'       => parametrosOro(52.0),
    ],
    10
);

cierto('detecta los dos roles de tela', $dos->roles() === ['principal', 'rib'], implode(' + ', $dos->roles()));
igual('principal · metros base (sin cambios)', $dos->tela('principal')->metrosBase, 11.0);
igual('rib · piezas por fila (50 ÷ 25)',       $dos->tela('rib')->piezas[0]->piezasPorFila, 2);
igual('rib · suma geométrica en cm',           $dos->tela('rib')->largoTotalMm / 10, 100);
igual('rib · metros base',                     $dos->tela('rib')->metrosBase, 1.22222, 0.001);

try {
    $motorDos->calcular(['principal' => parametrosOro()], 10);
    cierto('exige una tela para cada rol', false);
} catch (ExcepcionConsumo $e) {
    cierto('exige una tela para cada rol', str_contains($e->getMessage(), 'rib'));
}


// ---------------------------------------------------------------------
seccion('PRUEBA 9 · La calibración no contamina el consumo base');
// ---------------------------------------------------------------------

$calibrado = $motor->calcular(['principal' => parametrosOro(102.0, 1.08)], 10)->tela('principal');

igual('metros base (idéntico al no calibrado)', $calibrado->metrosBase,  11.0);
igual('metros finales (11,00 × 1,08)',          $calibrado->metrosFinal, 11.88);
igual('el factor queda registrado',             $calibrado->parametros->factorCalibracion, 1.08);

// Esta es la propiedad que impide que los factores se compongan unos
// sobre otros y borren lo aprendido (ver docs/decisiones.md, D-03).
cierto(
    'base invariante ante el factor',
    abs($calibrado->metrosBase - $tela->metrosBase) < 1e-9,
    'el factor solo mueve el final, nunca la línea base'
);


// ---------------------------------------------------------------------
seccion('PRUEBA 10 · Sensatez con el catálogo real (NO es prueba de correctitud)');
// ---------------------------------------------------------------------

echo '  Estas comprobaciones solo detectan disparates. Los consumos de una ficha' . PHP_EOL;
echo '  técnica son estimaciones, no mediciones de taller, así que no sirven para' . PHP_EOL;
echo '  validar que el motor acierte — solo para ver que no delire.' . PHP_EOL;

try {
    $tipos = BaseDatos::filas(
        'SELECT id, slug, nombre, medidas_base, piezas FROM tipos_prenda ORDER BY id'
    );

    $anchosPorRol = ['principal' => 180.0, 'rib' => 90.0];

    foreach ($tipos as $tipo) {
        $medidas = BaseDatos::json($tipo['medidas_base']);
        $motorReal = MotorConsumo::desdeDefinicion(BaseDatos::json($tipo['piezas']), $medidas);

        $parametros = [];
        foreach ($motorReal->roles() as $rol) {
            $parametros[$rol] = new ParametrosTrazo(
                anchoTelaCm: $anchosPorRol[$rol] ?? 150.0,
                eficienciaCorte: 0.85,
                mermaPct: 10.0,
            );
        }

        $res = $motorReal->calcular($parametros, 50, 'M');

        subseccion($tipo['nombre'] . ' · talla M · lote de 50');

        foreach ($res->roles() as $rol) {
            $t = $res->tela($rol);
            printf(
                '    %-10s %6.2f m/prenda   aprovechamiento del rollo %5.1f %%%s',
                $rol,
                $t->metrosPorUnidad(),
                $t->aprovechamiento() * 100,
                PHP_EOL
            );
        }

        entreRango(
            'consumo total por prenda dentro de lo plausible',
            $res->metrosTotalesPorUnidad(),
            0.60,
            3.00
        );
    }
} catch (Throwable $e) {
    cierto('catálogo real accesible', false, $e->getMessage());
}


// ---------------------------------------------------------------------
echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. El motor de consumo coincide con la cuenta a mano." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
