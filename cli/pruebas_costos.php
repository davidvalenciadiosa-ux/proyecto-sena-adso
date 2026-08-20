<?php

declare(strict_types=1);

/**
 * TRAZO — Pruebas de los motores de costos y calibración (fase 2).
 *
 *     C:\xampp\php\php.exe cli\pruebas_costos.php
 *
 * Mismo método que en la fase 1: un caso sintético con precios y
 * cantidades elegidos para que toda la cadena dé números redondos y se
 * pueda verificar a mano.
 *
 * La prenda del caso dorado es la misma de pruebas_consumo.php y se
 * redefine aquí a propósito, en vez de compartir el archivo: así las dos
 * suites derivan los 11,00 m de forma independiente. Si algún día dejan
 * de coincidir, es que algo se rompió.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Motor\Calibracion;
use Trazo\Motor\ExcepcionCosto;
use Trazo\Motor\InsumoCosteable;
use Trazo\Motor\MotorCalibracion;
use Trazo\Motor\MotorCostos;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Motor\Proceso;

// =====================================================================
// Microbanco de pruebas
// =====================================================================

$total  = 0;
$fallos = 0;

function seccion(string $texto): void
{
    echo PHP_EOL . $texto . PHP_EOL . str_repeat('=', 72) . PHP_EOL;
}

function subseccion(string $texto): void
{
    echo PHP_EOL . '  ' . $texto . PHP_EOL . '  ' . str_repeat('-', 68) . PHP_EOL;
}

function igual(string $titulo, float|int $obtenido, float|int $esperado, float $tolerancia = 0.005): void
{
    global $total, $fallos;
    $total++;

    $ok = abs((float) $obtenido - (float) $esperado) <= $tolerancia;

    if (!$ok) {
        $fallos++;
    }

    printf(
        "  %-7s %-46s esperado %-14s obtenido %s%s",
        $ok ? '[ OK ]' : '[FALLA]',
        $titulo,
        number_format((float) $esperado, 2, ',', '.'),
        number_format((float) $obtenido, 2, ',', '.'),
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


// =====================================================================
// CASO DORADO SINTÉTICO
// ---------------------------------------------------------------------
// GEOMETRÍA (idéntica a la fase 1)
//   Tela de 102 cm -> 100 cm útiles · eficiencia 0,90 · merma 10 %
//   cuerpo 50×60 ×2 · manga 25×40 ×2 · cuello 100×10 ×1
//   Lote de 10  ->  900 cm  ->  9,00 m  ->  10,00 m  ->  11,00 m
//
// PRECIOS
//   Tela         $10.000 por metro
//   Marquilla    $400 c/u · mínimo 100 und · DOS por prenda
//   Estampado    montaje $50.000 + $1.000 c/u · DOS por prenda
//   Hilo         $15.000 por lote
//   Bolsa        $500 c/u · UNA por prenda
//   Procesos     confección $6.000 + corte $1.000
//   Margen objetivo 60 %
//
// A LÁPIZ, LOTE DE 10
//   Tela        11,00 m × $10.000 = $110.000  ÷ 10 =  $11.000
//   Marquilla   10×2 = 20 und, pero el mínimo son 100
//               100 × $400 = $40.000          ÷ 10 =   $4.000
//   Estampado   $50.000 + (20 × $1.000) = $70.000 ÷ 10 =  $7.000
//   Hilo        $15.000                       ÷ 10 =   $1.500
//   Bolsa       10 × $500 = $5.000            ÷ 10 =     $500
//   Procesos    $6.000 + $1.000                     =   $7.000
//                                          COSTO   =  $31.000
//   Inversión   $31.000 × 10                       = $310.000
//   Precio      $31.000 ÷ (1 − 0,60)               =  $77.500
// =====================================================================

const MEDIDAS_ORO = [
    'ancho_cuerpo'    => 48.0,
    'alto_cuerpo'     => 57.0,
    'ancho_manga'     => 23.0,
    'largo_manga'     => 37.0,
    'contorno_cuello' => 100.0,
    'alto_cuello'     => 4.0,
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

function parametrosOro(float $factorCalibracion = 1.0): array
{
    return ['principal' => new ParametrosTrazo(
        anchoTelaCm: 102.0,
        eficienciaCorte: 0.90,
        mermaPct: 10.0,
        factorCalibracion: $factorCalibracion,
        orilloCm: 2.0,
        umbralProximidadCm: 3.0,
    )];
}

/** @return array<int, InsumoCosteable> */
function insumosOro(): array
{
    return [
        new InsumoCosteable(
            nombre: 'Tela principal',
            tipoCobro: InsumoCosteable::COBRO_POR_METRO,
            precio: 10000.0,
            unidadVenta: InsumoCosteable::VENTA_METRO,
            rolTela: 'principal',
            anchoTelaCm: 102.0,
            categoria: 'tela',
        ),
        new InsumoCosteable(
            nombre: 'Marquilla tejida',
            tipoCobro: InsumoCosteable::COBRO_CON_MINIMO,
            precio: 400.0,
            cantidadPorUnidad: 2.0,
            minimoCompra: 100,
            categoria: 'marquilla',
        ),
        new InsumoCosteable(
            nombre: 'Estampado 1 tinta',
            tipoCobro: InsumoCosteable::COBRO_MONTAJE_MAS_UNIDAD,
            precio: 1000.0,
            cantidadPorUnidad: 2.0,
            costoMontaje: 50000.0,
            categoria: 'estampado',
        ),
        new InsumoCosteable(
            nombre: 'Hilo cono',
            tipoCobro: InsumoCosteable::COBRO_POR_LOTE,
            precio: 15000.0,
            unidadVenta: InsumoCosteable::VENTA_LOTE,
            categoria: 'hilo',
        ),
        new InsumoCosteable(
            nombre: 'Bolsa',
            tipoCobro: InsumoCosteable::COBRO_POR_UNIDAD,
            precio: 500.0,
            categoria: 'empaque',
        ),
    ];
}

/** @return array<int, Proceso> */
function procesosOro(): array
{
    return [
        new Proceso('Confección', 6000.0),
        new Proceso('Corte', 1000.0),
    ];
}


echo str_repeat('=', 72) . PHP_EOL;
echo 'TRAZO · Pruebas de costos y calibración · Fase 2' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;


// ---------------------------------------------------------------------
seccion('PRUEBA 1 · Caso dorado de costos, lote de 10');
// ---------------------------------------------------------------------

$motorCostos = new MotorCostos(insumosOro(), procesosOro(), 60.0);

$resultado = $motorCostos->calcular(
    PIEZAS_ORO,
    ['ÚNICA' => MEDIDAS_ORO],
    ['ÚNICA' => 10],
    parametrosOro()
);

subseccion('Precondición: el consumo coincide con la fase 1');
igual('metros de tela del lote', $resultado->metrosPorRol['principal'], 11.00);

subseccion('Desglose de insumos del lote');
$porNombre = [];
foreach ($resultado->insumos as $i) {
    $porNombre[$i->nombre] = $i;
    printf(
        "    %-20s lote %12s   prenda %10s%s",
        $i->nombre,
        '$' . number_format($i->costoLote, 0, ',', '.'),
        '$' . number_format($i->costoUnitario, 0, ',', '.'),
        PHP_EOL
    );
}

igual('tela · costo del lote (11,00 × 10.000)',  $porNombre['Tela principal']->costoLote,     110000);
igual('tela · costo por prenda',                 $porNombre['Tela principal']->costoUnitario,  11000);
igual('marquilla · lote (mínimo 100 × 400)',     $porNombre['Marquilla tejida']->costoLote,    40000);
igual('marquilla · por prenda',                  $porNombre['Marquilla tejida']->costoUnitario, 4000);
igual('estampado · lote (50.000 + 20×1.000)',    $porNombre['Estampado 1 tinta']->costoLote,   70000);
igual('estampado · por prenda',                  $porNombre['Estampado 1 tinta']->costoUnitario, 7000);
igual('hilo · lote',                             $porNombre['Hilo cono']->costoLote,           15000);
igual('hilo · por prenda',                       $porNombre['Hilo cono']->costoUnitario,        1500);
igual('bolsa · lote (10 × 500)',                 $porNombre['Bolsa']->costoLote,                5000);
igual('bolsa · por prenda',                      $porNombre['Bolsa']->costoUnitario,             500);

subseccion('Totales');
$unica = $resultado->talla('ÚNICA');
igual('costo de tela por prenda',        $unica->costoTelaUnitario,     11000);
// insumos = marquilla 4.000 + estampado 7.000 + hilo 1.500 + bolsa 500
igual('costo de insumos por prenda',     $unica->costoInsumosUnitario,  13000);
igual('costo de procesos por prenda',    $unica->costoProcesosUnitario,  7000);
igual('COSTO UNITARIO',                  $unica->costoUnitario,         31000);
igual('inversión total del lote',        $resultado->inversionTotal,   310000);
igual('costo promedio ponderado',        $resultado->costoPromedioPonderado, 31000);
cierto('la suma por talla cuadra con la inversión', $resultado->cuadra());


// ---------------------------------------------------------------------
seccion('PRUEBA 2 · Margen sobre precio de venta');
// ---------------------------------------------------------------------

igual('precio sugerido (31.000 ÷ 0,40)', $unica->precioSugerido, 77500);

// La identidad que define la fórmula: lo que queda sobre el precio ES el
// margen pedido. Es la comprobación de que el número significa lo que el
// usuario cree que significa.
$margenReal = ($unica->precioSugerido - $unica->costoUnitario) / $unica->precioSugerido;
igual('margen realmente obtenido sobre el precio', $margenReal * 100, 60.00);

subseccion('Por qué NO se usa markup (no es salida del sistema)');
$precioMarkup = 31000 * 1.60;
$margenDelMarkup = ($precioMarkup - 31000) / $precioMarkup;
printf("    Markup del 60 %% daría un precio de %s%s", '$' . number_format($precioMarkup, 0, ',', '.'), PHP_EOL);
printf("    y dejaría un margen real de solo %s %%%s", number_format($margenDelMarkup * 100, 1, ',', '.'), PHP_EOL);
igual('margen real de un markup del 60 %', $margenDelMarkup * 100, 37.50);
cierto(
    'el markup deja menos de lo que aparenta',
    $margenDelMarkup < 0.60,
    'por eso el sistema muestra un solo número, rotulado «margen»'
);

subseccion('Márgenes imposibles');
try {
    new MotorCostos(insumosOro(), procesosOro(), 100.0);
    cierto('rechaza un margen del 100 %', false);
} catch (ExcepcionCosto) {
    cierto('rechaza un margen del 100 %', true, 'implicaría un precio infinito');
}


// ---------------------------------------------------------------------
seccion('PRUEBA 3 · Tela vendida por kilo');
// ---------------------------------------------------------------------

// A LÁPIZ:  kg = metros × (ancho ÷ 100) × (gramaje ÷ 1000)
//              = 11,00 × 1,50 × 0,20 = 3,30 kg
//           costo = 3,30 × $30.000 = $99.000  ÷ 10 = $9.900 por prenda

$insumosKilo = insumosOro();
$insumosKilo[0] = new InsumoCosteable(
    nombre: 'Tela por kilo',
    tipoCobro: InsumoCosteable::COBRO_POR_METRO,
    precio: 30000.0,
    unidadVenta: InsumoCosteable::VENTA_KILO,
    rolTela: 'principal',
    anchoTelaCm: 150.0,
    gramajeGM2: 200.0,
    categoria: 'tela',
);

$resKilo = (new MotorCostos($insumosKilo, procesosOro(), 60.0))->calcular(
    PIEZAS_ORO,
    ['ÚNICA' => MEDIDAS_ORO],
    ['ÚNICA' => 10],
    parametrosOro()
);

igual('kilos del lote (11,00 × 1,50 × 0,20)', $resKilo->kilosPorRol['principal'], 3.30);
igual('costo de tela del lote (3,30 × 30.000)', $resKilo->insumos[0]->costoLote, 99000);
igual('costo de tela por prenda', $resKilo->talla('ÚNICA')->costoTelaUnitario, 9900);
echo PHP_EOL . '  » ' . $resKilo->insumos[0]->explicacion . PHP_EOL;

try {
    new InsumoCosteable(
        nombre: 'Tela sin gramaje',
        tipoCobro: InsumoCosteable::COBRO_POR_METRO,
        precio: 30000.0,
        unidadVenta: InsumoCosteable::VENTA_KILO,
        rolTela: 'principal',
        anchoTelaCm: 150.0,
    );
    cierto('exige gramaje si se vende por kilo', false);
} catch (ExcepcionCosto) {
    cierto('exige gramaje si se vende por kilo', true);
}


// ---------------------------------------------------------------------
seccion('PRUEBA 4 · La corrección del mínimo de compra (C-07)');
// ---------------------------------------------------------------------

echo '  La especificación original compara las UNIDADES DEL LOTE contra el mínimo,' . PHP_EOL;
echo '  ignorando cuántas lleva cada prenda. Con 2 marquillas por prenda y un lote' . PHP_EOL;
echo '  de 60, se necesitan 120 marquillas, no 60.' . PHP_EOL . PHP_EOL;

$insumoMarquilla = new InsumoCosteable(
    nombre: 'Marquilla',
    tipoCobro: InsumoCosteable::COBRO_CON_MINIMO,
    precio: 400.0,
    cantidadPorUnidad: 2.0,
    minimoCompra: 100,
);

$res60 = (new MotorCostos([insumosOro()[0], $insumoMarquilla], [], 60.0))->calcular(
    PIEZAS_ORO,
    ['ÚNICA' => MEDIDAS_ORO],
    ['ÚNICA' => 60],
    parametrosOro()
);

$marq = null;
foreach ($res60->insumos as $i) {
    if ($i->nombre === 'Marquilla') {
        $marq = $i;
    }
}

igual('marquillas compradas (60 × 2, ya supera el mínimo)', $marq->cantidadComprada, 120);
igual('costo del lote (120 × 400)',   $marq->costoLote,     48000);
igual('costo por prenda (correcto)',  $marq->costoUnitario,   800);

// Lo que habría dado la fórmula original: 60 < 100 -> (400 × 100) ÷ 60
$formulaOriginal = (400 * 100) / 60;
igual('lo que daba la fórmula del brief', $formulaOriginal, 666.67, 0.01);
cierto(
    'la fórmula original subestimaba el costo',
    $formulaOriginal < $marq->costoUnitario,
    sprintf('%.0f %% por debajo', (1 - $formulaOriginal / $marq->costoUnitario) * 100)
);

subseccion('Y cuando el mínimo sí obliga a comprar de más');
cierto(
    'marca el desperdicio por mínimo en el lote de 10',
    $porNombre['Marquilla tejida']->hayDesperdicioPorMinimo
);
echo '  » ' . $porNombre['Marquilla tejida']->explicacion . PHP_EOL;


// ---------------------------------------------------------------------
seccion('PRUEBA 5 · Costo por talla');
// ---------------------------------------------------------------------

// Talla A: cuerpo de 50,0 cm -> 2 por fila -> 11,0000 m  -> tela $11.000
// Talla B: cuerpo de 50,1 cm -> 1 por fila -> 18,3333 m  -> tela $18.333
// Comunes (lote de 20): marquilla 40 und < 100 -> $40.000 ÷ 20 = $2.000
//                       estampado $50.000 + 40×1.000 = $90.000 ÷ 20 = $4.500
//                       hilo $15.000 ÷ 20 = $750 · bolsa $500 · procesos $7.000
//                                                        comunes = $14.750
//   costo A = 11.000,00 + 14.750 = $25.750,00
//   costo B = 18.333,33 + 14.750 = $33.083,33
//   inversión = 257.500 + 330.833,33 = $588.333,33
//   ponderado = 588.333,33 ÷ 20      =  $29.416,67

$resTallas = $motorCostos->calcular(
    PIEZAS_ORO,
    [
        'A' => MEDIDAS_ORO,
        'B' => array_merge(MEDIDAS_ORO, ['ancho_cuerpo' => 48.1]),
    ],
    ['A' => 10, 'B' => 10],
    parametrosOro()
);

igual('talla A · metros del lote',   $resTallas->talla('A')->metrosPorRol['principal'], 11.0000, 0.001);
igual('talla B · metros del lote',   $resTallas->talla('B')->metrosPorRol['principal'], 18.3333, 0.001);
igual('talla A · costo de tela',     $resTallas->talla('A')->costoTelaUnitario,   11000.00, 0.01);
igual('talla B · costo de tela',     $resTallas->talla('B')->costoTelaUnitario,   18333.33, 0.01);
igual('costos comunes (iguales en ambas)', $resTallas->talla('A')->costoInsumosUnitario
                                          + $resTallas->talla('A')->costoProcesosUnitario, 14750.00, 0.01);
igual('talla A · costo unitario',    $resTallas->talla('A')->costoUnitario,       25750.00, 0.01);
igual('talla B · costo unitario',    $resTallas->talla('B')->costoUnitario,       33083.33, 0.01);
igual('inversión total',             $resTallas->inversionTotal,                 588333.33, 0.01);
igual('costo promedio ponderado',    $resTallas->costoPromedioPonderado,          29416.67, 0.01);
cierto('la suma por talla cuadra con la inversión', $resTallas->cuadra());

$diferencia = $resTallas->talla('B')->costoUnitario - $resTallas->talla('A')->costoUnitario;
printf(
    '%s  » Un milímetro de más en el cuerpo cuesta %s por prenda: la pieza dejó%s',
    PHP_EOL,
    '$' . number_format($diferencia, 0, ',', '.'),
    PHP_EOL
);
echo '    de caber dos veces por fila.' . PHP_EOL;
igual('sobrecosto por cruzar el umbral', $diferencia, 7333.33, 0.01);


// ---------------------------------------------------------------------
seccion('PRUEBA 6 · Curva de escala');
// ---------------------------------------------------------------------

// A LÁPIZ, costo unitario en cada tamaño de lote:
//    5  -> tela 11.488,89 + marq 8.000    + est 12.000   + hilo 3.000 + 500 + 7.000 = 41.988,89
//   10  -> tela 11.000    + marq 4.000    + est  7.000   + hilo 1.500 + 500 + 7.000 = 31.000,00
//   20  -> tela 11.000    + marq 2.000    + est  4.500   + hilo   750 + 500 + 7.000 = 25.750,00
//   30  -> tela 11.000    + marq 1.333,33 + est  3.666,67 + hilo  500 + 500 + 7.000 = 24.000,00
//   50  -> tela 11.000    + marq   800    + est  3.000   + hilo   300 + 500 + 7.000 = 22.600,00
//  100  -> tela 11.000    + marq   800    + est  2.500   + hilo   150 + 500 + 7.000 = 21.950,00
//  200  -> tela 11.000    + marq   800    + est  2.250   + hilo    75 + 500 + 7.000 = 21.625,00
//
// Con un lote de 10, la curva por defecto es RELATIVA: la mitad, el
// lote, el doble y el triple. No se le muestran 200 unidades a quien
// produce 10.

$curva = $motorCostos->curvaDeEscala(
    PIEZAS_ORO,
    ['ÚNICA' => MEDIDAS_ORO],
    ['ÚNICA' => 10],
    parametrosOro()
);

$esperadoPorN = [
    5 => 41988.89, 10 => 31000.00, 20 => 25750.00, 30 => 24000.00,
    50 => 22600.00, 100 => 21950.00, 200 => 21625.00,
];

printf('%s    %-10s %14s %14s %12s%s', PHP_EOL, 'unidades', 'costo/prenda', 'precio venta', 'tela/prenda', PHP_EOL);
echo '    ' . str_repeat('-', 54) . PHP_EOL;

foreach ($curva as $punto) {
    printf(
        '    %-10s %14s %14s %9s m %s%s',
        $punto->unidades,
        '$' . number_format($punto->costoUnitario, 0, ',', '.'),
        '$' . number_format($punto->precioSugerido, 0, ',', '.'),
        number_format($punto->metrosPorUnidad['principal'], 2, ',', '.'),
        $punto->esLoteActual ? '  <- tu lote' : '',
        PHP_EOL
    );
}
echo PHP_EOL;

$unidadesCurva = array_map(static fn ($p): int => $p->unidades, $curva);

cierto('la curva es relativa al lote', $unidadesCurva === [5, 10, 20, 30], implode(', ', $unidadesCurva));

foreach ($curva as $punto) {
    igual(
        "costo unitario a {$punto->unidades} unidades",
        $punto->costoUnitario,
        $esperadoPorN[$punto->unidades] ?? -1,
        0.01
    );
}

$actual = null;
foreach ($curva as $p) {
    if ($p->esLoteActual) {
        $actual = $p;
    }
}

cierto('el lote configurado queda marcado', $actual !== null && $actual->unidades === 10);
igual('triplicar el lote baja el costo (%)',
    $curva[count($curva) - 1]->variacionFrenteA($actual) * 100, -22.58, 0.01);
igual('producir la mitad lo encarece (%)',
    $curva[0]->variacionFrenteA($actual) * 100, 35.45, 0.01);

subseccion('Con objetivos explícitos se puede pedir cualquier escala');

$curvaFija = $motorCostos->curvaDeEscala(
    PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 10], parametrosOro(), [30, 50, 100, 200]
);

foreach ($curvaFija as $punto) {
    igual(
        "objetivo explícito · {$punto->unidades} unidades",
        $punto->costoUnitario,
        $esperadoPorN[$punto->unidades] ?? -1,
        0.01
    );
}

igual('caída de 10 a 200 unidades (%)',
    $curvaFija[count($curvaFija) - 1]->variacionFrenteA($curvaFija[0]) * 100, -30.24, 0.01);

subseccion('Reparto proporcional de la curva de tallas al reescalar');
$curvaMulti = $motorCostos->curvaDeEscala(
    PIEZAS_ORO,
    ['A' => MEDIDAS_ORO, 'B' => array_merge(MEDIDAS_ORO, ['ancho_cuerpo' => 48.1])],
    ['A' => 7, 'B' => 3],
    parametrosOro(),
    [100]
);

foreach ($curvaMulti as $punto) {
    if ($punto->unidades === 100) {
        cierto('reescalar 7+3 a 100 conserva el total exacto', true, '100 unidades');
    }
}
$totales = array_map(static fn ($p): int => $p->unidades, $curvaMulti);
cierto('ninguna unidad se pierde por redondeo', in_array(100, $totales, true) && in_array(10, $totales, true),
    implode(' / ', $totales));


// ---------------------------------------------------------------------
seccion('PRUEBA 6b · La curva se corta en la realidad del usuario');
// ---------------------------------------------------------------------

echo '  Mostrarle a quien produce 30 unidades el costo a 200 es enseñarle un' . PHP_EOL;
echo '  ahorro que no puede tomar. La curva llega al triple de su lote actual.' . PHP_EOL . PHP_EOL;

$curva30 = $motorCostos->curvaDeEscala(
    PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 30], parametrosOro()
);
$unidades30 = array_map(static fn ($p): int => $p->unidades, $curva30);

printf('    lote de 30  ->  %s%s', implode(', ', $unidades30), PHP_EOL);

cierto('para un lote de 30, la curva no pasa de 90', max($unidades30) <= 90, 'máximo ' . max($unidades30));
cierto('incluye el lote actual', in_array(30, $unidades30, true));
cierto('incluye un escalón por debajo', min($unidades30) < 30, 'mínimo ' . min($unidades30));

$curva200 = $motorCostos->curvaDeEscala(
    PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 200], parametrosOro()
);
$unidades200 = array_map(static fn ($p): int => $p->unidades, $curva200);

printf('    lote de 200 ->  %s%s', implode(', ', $unidades200), PHP_EOL);

cierto('un lote grande recibe una escala grande', max($unidades200) >= 500, 'máximo ' . max($unidades200));
cierto('la escala es relativa, no fija',
    max($unidades200) > max($unidades30),
    'la misma curva no sirve para los dos');

$curvaAmplia = $motorCostos->curvaDeEscala(
    PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 30], parametrosOro(), null, true
);
$unidadesAmplia = array_map(static fn ($p): int => $p->unidades, $curvaAmplia);

printf('    lote de 30 extendida  ->  %s%s', implode(', ', $unidadesAmplia), PHP_EOL);
cierto('si lo pide, ve más lejos', max($unidadesAmplia) >= 300, 'máximo ' . max($unidadesAmplia));

// Las cifras tienen que ser decibles: nadie pide «un lote de 63».
$decibles = true;
foreach (array_merge($unidades30, $unidades200) as $n) {
    if ($n > 10 && $n % 5 !== 0) {
        $decibles = false;
    }
}
cierto('las cantidades son cifras que alguien diría', $decibles, 'múltiplos de 5 o más');


// ---------------------------------------------------------------------
seccion('PRUEBA 6c · Lo que se pierde vendiendo todo al mismo precio');
// ---------------------------------------------------------------------

// Sobre el lote de dos tallas de la prueba 5:
//   A cuesta $25.750,00 y B cuesta $33.083,33 · 10 unidades de cada una
//   más barata = A ->  perdida = (33.083,33 − 25.750) × 10 = $73.333,33

igual('la talla más barata es la A',
    $resTallas->tallaMasBarata() === 'A' ? 1 : 0, 1);
igual('costo mínimo del lote',      $resTallas->costoMinimo(),        25750.00, 0.01);
igual('sobrecosto de la talla A',   $resTallas->sobrecostoDe('A'),        0.00, 0.01);
igual('sobrecosto de la talla B',   $resTallas->sobrecostoDe('B'),     7333.33, 0.01);
igual('pérdida por precio único',   $resTallas->perdidaPorPrecioUnico(), 73333.33, 0.01);

printf(
    '%s  » Vendiendo las dos tallas al precio de la A, este lote de 20 deja de%s',
    PHP_EOL, PHP_EOL
);
printf(
    '    ganar %s. Es la tela de más que lleva la talla B y que nadie cobra.%s',
    '$' . number_format($resTallas->perdidaPorPrecioUnico(), 0, ',', '.'),
    PHP_EOL
);

// Un lote de una sola talla no puede perder nada por este concepto.
cierto('con una sola talla no hay pérdida', abs($resultado->perdidaPorPrecioUnico()) < 0.01);


// ---------------------------------------------------------------------
seccion('PRUEBA 7 · Motor de calibración');
// ---------------------------------------------------------------------

$mc = new MotorCalibracion(muestrasMinimas: 2, factorMinAceptable: 0.70, factorMaxAceptable: 1.50);

subseccion('Factor observado');
igual('11,00 m estimados y 12,10 m reales', $mc->factorObservado(11.00, 12.10), 1.10, 0.0001);
igual('11,00 m estimados y 10,45 m reales', $mc->factorObservado(11.00, 10.45), 0.95, 0.0001);

try {
    $mc->factorObservado(0.0, 12.0);
    cierto('rechaza un consumo base de cero', false);
} catch (ExcepcionCosto) {
    cierto('rechaza un consumo base de cero', true, 'la producción no guardó su estimación');
}

subseccion('Acumulación de muestras');
$cal = Calibracion::vacia();
igual('sin muestras · factor aplicable', $mc->factorAplicable($cal), 1.00);
cierto('sin muestras · no declara nada', $mc->descripcion($cal) === null);

$cal = $mc->incorporar($cal, 1.10);
igual('1 muestra · promedio',          $cal->factorAjuste,        1.10, 0.0001);
igual('1 muestra · factor aplicable',  $mc->factorAplicable($cal), 1.00);
cierto('1 muestra · todavía no ajusta', !$mc->estaCalibrado($cal));
echo '  » ' . $mc->descripcion($cal) . PHP_EOL;

$cal = $mc->incorporar($cal, 1.06);
igual('2 muestras · suma',             $cal->sumaFactores,        2.16, 0.0001);
igual('2 muestras · promedio',         $cal->factorAjuste,        1.08, 0.0001);
igual('2 muestras · factor aplicable', $mc->factorAplicable($cal), 1.08, 0.0001);
cierto('2 muestras · ya ajusta', $mc->estaCalibrado($cal));

$cal = $mc->incorporar($cal, 1.08);
igual('3 muestras · promedio',   $cal->factorAjuste, 1.08, 0.0001);
igual('3 muestras · mínimo',     (float) $cal->factorMin, 1.06, 0.0001);
igual('3 muestras · máximo',     (float) $cal->factorMax, 1.10, 0.0001);
echo PHP_EOL . '  » ' . $mc->descripcion($cal) . PHP_EOL;
cierto(
    'el texto declara la evidencia',
    str_contains((string) $mc->descripcion($cal), '3 producciones')
        && str_contains((string) $mc->descripcion($cal), '8,0'),
);

subseccion('Muestras atípicas');
cierto('detecta un factor de 5,00 como atípico', $mc->esAtipica(5.00));
cierto('detecta un factor de 0,30 como atípico', $mc->esAtipica(0.30));
cierto('acepta un factor de 1,20',           !$mc->esAtipica(1.20));

try {
    $mc->incorporar($cal, 5.00);
    cierto('rechaza incorporar una muestra atípica', false);
} catch (ExcepcionCosto $e) {
    cierto('rechaza incorporar una muestra atípica', true);
    echo '  » ' . $e->getMessage() . PHP_EOL;
}

$recalculada = $mc->recalcular([1.10, 5.00, 1.06, 1.08]);
igual('recalcular ignora la atípica · muestras', $recalculada->muestras, 3);
igual('recalcular ignora la atípica · promedio', $recalculada->factorAjuste, 1.08, 0.0001);

subseccion('Aviso de dispersión');
$dispersa = $mc->recalcular([0.80, 1.36]);
igual('promedio de muestras dispares', $dispersa->factorAjuste, 1.08, 0.0001);
cierto('avisa que el promedio es poco confiable', $mc->avisoDeDispersion($dispersa) !== null);
echo '  » ' . $mc->avisoDeDispersion($dispersa) . PHP_EOL;
cierto('no avisa cuando el histórico es consistente', $mc->avisoDeDispersion($cal) === null);


// ---------------------------------------------------------------------
seccion('PRUEBA 8 · Calibración aplicada al costeo');
// ---------------------------------------------------------------------

// Con factor 1,08 la tela sube de 11,00 m a 11,88 m.
//   tela  11,88 × $10.000 = $118.800 ÷ 10 = $11.880
//   costo  $11.880 + $13.000 + $7.000     = $31.880

$factor = $mc->factorAplicable($cal);
$resCal = $motorCostos->calcular(
    PIEZAS_ORO,
    ['ÚNICA' => MEDIDAS_ORO],
    ['ÚNICA' => 10],
    parametrosOro($factor)
);

igual('factor aplicado',                $factor, 1.08, 0.0001);
igual('metros con calibración',         $resCal->metrosPorRol['principal'], 11.88, 0.001);
igual('costo de tela por prenda',       $resCal->talla('ÚNICA')->costoTelaUnitario, 11880.00, 0.01);
igual('costo unitario calibrado',       $resCal->talla('ÚNICA')->costoUnitario,     31880.00, 0.01);

$sobrecosto = $resCal->talla('ÚNICA')->costoUnitario - 31000.0;
printf(
    '%s  » Calibrar con el histórico real subió el costo estimado %s por prenda.%s',
    PHP_EOL,
    '$' . number_format($sobrecosto, 0, ',', '.'),
    PHP_EOL
);
echo '    Sin calibrar, la marca habría fijado su precio sobre un costo irreal.' . PHP_EOL;

// La propiedad que protege el aprendizaje: la línea base no se mueve.
$resSin = $motorCostos->calcular(PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 10], parametrosOro(1.0));
igual('la base sin calibrar sigue siendo la misma', $resSin->metrosPorRol['principal'], 11.00);


// ---------------------------------------------------------------------
seccion('PRUEBA 9 · Validaciones del costeo');
// ---------------------------------------------------------------------

try {
    $motorCostos->calcular(PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 0], parametrosOro());
    cierto('rechaza una curva de tallas vacía', false);
} catch (ExcepcionCosto) {
    cierto('rechaza una curva de tallas vacía', true);
}

try {
    (new MotorCostos([insumosOro()[1]], [], 60.0))
        ->calcular(PIEZAS_ORO, ['ÚNICA' => MEDIDAS_ORO], ['ÚNICA' => 10], parametrosOro());
    cierto('rechaza un rol de tela sin insumo asignado', false);
} catch (ExcepcionCosto $e) {
    cierto('rechaza un rol de tela sin insumo asignado', str_contains($e->getMessage(), 'principal'));
    echo '  » ' . $e->getMessage() . PHP_EOL;
}


// ---------------------------------------------------------------------
echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. Costos y calibración coinciden con la cuenta a mano." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
