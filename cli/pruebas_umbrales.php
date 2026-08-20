<?php

declare(strict_types=1);

/**
 * TRAZO — Pruebas del localizador de umbrales (fase 4).
 *
 *     C:\xampp\php\php.exe cli\pruebas_umbrales.php
 *
 * umbralesDeMedida() es lo que permite dibujar marcas FIJAS sobre el
 * riel del control, en la posición exacta donde una pieza deja de caber
 * otra vez a lo ancho del rollo.
 *
 * Es una capacidad distinta de la del aviso de la fase 1:
 *
 *   avisoDeUmbral()     «¿estás cerca de un borde?»
 *   umbralesDeMedida()  «¿dónde están todos los bordes?»
 *
 * Lo segundo se puede mostrar antes de que el usuario se acerque, y por
 * eso se lee como información y no como error.
 *
 * Como en las fases anteriores, el caso es sintético y verificable a
 * mano: tela de 102 cm, 100 cm útiles, y una pieza cuyo ancho es la
 * medida más 2 cm de holgura. Los bordes caen donde la división entera
 * cambia de resultado.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Motor\MotorConsumo;
use Trazo\Motor\ParametrosTrazo;

$total  = 0;
$fallos = 0;

function seccion(string $texto): void
{
    echo PHP_EOL . $texto . PHP_EOL . str_repeat('=', 72) . PHP_EOL;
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

function igual(string $titulo, float|int $obtenido, float|int $esperado): void
{
    cierto(
        $titulo,
        abs((float) $obtenido - (float) $esperado) < 0.005,
        'esperado ' . $esperado . ', obtenido ' . $obtenido
    );
}

const PIEZAS = ['piezas' => [
    ['clave' => 'cuerpo', 'nombre' => 'Cuerpo', 'tela' => 'principal', 'cantidad' => 2,
     'ancho' => ['medida' => 'ancho_cuerpo', 'factor' => 1, 'holgura_cm' => 2],
     'alto'  => ['medida' => 'alto_cuerpo',  'factor' => 1, 'holgura_cm' => 3]],
    ['clave' => 'manga', 'nombre' => 'Manga', 'tela' => 'principal', 'cantidad' => 2,
     'ancho' => ['medida' => 'ancho_manga', 'factor' => 1, 'holgura_cm' => 2],
     'alto'  => ['medida' => 'largo_manga', 'factor' => 1, 'holgura_cm' => 3]],
]];

const MEDIDAS = [
    'ancho_cuerpo' => 48.0,
    'alto_cuerpo'  => 57.0,
    'ancho_manga'  => 23.0,
    'largo_manga'  => 37.0,
];

function parametros(): array
{
    return ['principal' => new ParametrosTrazo(
        anchoTelaCm: 102.0,      // 100 cm útiles tras descontar el orillo
        eficienciaCorte: 0.90,
        mermaPct: 10.0,
        orilloCm: 2.0,
        umbralProximidadCm: 3.0,
    )];
}

echo str_repeat('=', 72) . PHP_EOL;
echo 'TRAZO · Pruebas del localizador de umbrales · Fase 4' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;

$motor = MotorConsumo::desdeDefinicion(PIEZAS, MEDIDAS);


// ---------------------------------------------------------------------
seccion('PRUEBA 1 · Dónde están los bordes del cuerpo');
// ---------------------------------------------------------------------

// A LÁPIZ, con 100 cm útiles y ancho de pieza = medida + 2. El último
// ancho que todavía permite k piezas por fila es 100 ÷ k:
//   k = 4  ->  pieza 25,0 cm  ->  medida 23,0
//   k = 3  ->  pieza 33,3 cm  ->  medida 31,3
//   k = 2  ->  pieza 50,0 cm  ->  medida 48,0
//   k = 1  ->  pieza 100,0 cm ->  medida 98,0  (fuera del rango)
// En el rango de 20 a 60 cm caen TRES bordes, no dos.

$umbrales = $motor->umbralesDeMedida('ancho_cuerpo', parametros(), 20.0, 60.0);

igual('encuentra 3 bordes en el rango 20–60', count($umbrales), 3);

if (count($umbrales) === 3) {
    igual('primer borde en 23,0 cm',   $umbrales[0]['medida_cm'], 23.0);
    igual('  pasa de 4 piezas',        $umbrales[0]['piezas_antes'], 4);
    igual('  a 3 piezas',              $umbrales[0]['piezas_despues'], 3);

    igual('segundo borde en 31,3 cm',  $umbrales[1]['medida_cm'], 31.3);
    igual('  pasa de 3 piezas',        $umbrales[1]['piezas_antes'], 3);
    igual('  a 2 piezas',              $umbrales[1]['piezas_despues'], 2);

    igual('tercer borde en 48,0 cm',   $umbrales[2]['medida_cm'], 48.0);
    igual('  pasa de 2 piezas',        $umbrales[2]['piezas_antes'], 2);
    igual('  a 1 pieza',               $umbrales[2]['piezas_despues'], 1);

    cierto('identifica la pieza', $umbrales[0]['pieza_nombre'] === 'Cuerpo');
    cierto('identifica el rol de tela', $umbrales[0]['rol'] === 'principal');
}

// Los bordes NO están repartidos de forma pareja: entre el de 23,0 y el
// de 31,3 hay 8,3 cm, y entre el de 31,3 y el de 48,0 hay 16,7. Cuanto
// más ancha es la pieza, más lejos queda el siguiente borde y más caro
// resulta cruzarlo. Es exactamente lo que la marca del riel deja ver de
// un vistazo y ninguna cifra sola comunica.
cierto(
    'los bordes se separan a medida que la pieza crece',
    ($umbrales[2]['medida_cm'] - $umbrales[1]['medida_cm'])
        > ($umbrales[1]['medida_cm'] - $umbrales[0]['medida_cm']),
    sprintf(
        '%s cm y luego %s cm',
        number_format($umbrales[1]['medida_cm'] - $umbrales[0]['medida_cm'], 1, ',', '.'),
        number_format($umbrales[2]['medida_cm'] - $umbrales[1]['medida_cm'], 1, ',', '.')
    )
);

echo PHP_EOL;
foreach ($umbrales as $u) {
    printf(
        "    %s cm  ->  «%s» pasa de %d a %d piezas por fila%s",
        number_format($u['medida_cm'], 1, ',', '.'),
        $u['pieza_nombre'],
        $u['piezas_antes'],
        $u['piezas_despues'],
        PHP_EOL
    );
}


// ---------------------------------------------------------------------
seccion('PRUEBA 2 · Los bordes coinciden con el consumo real');
// ---------------------------------------------------------------------

// La comprobación que de verdad importa: en el valor del borde el
// consumo todavía es el bajo, y un milímetro más allá salta.

foreach ($umbrales as $u) {
    $justo   = $u['medida_cm'];
    $pasado  = $u['medida_cm'] + 0.1;

    $consumoJusto = MotorConsumo::desdeDefinicion(PIEZAS, array_merge(MEDIDAS, ['ancho_cuerpo' => $justo]))
        ->calcular(parametros(), 12, '', false)->tela('principal');

    $consumoPasado = MotorConsumo::desdeDefinicion(PIEZAS, array_merge(MEDIDAS, ['ancho_cuerpo' => $pasado]))
        ->calcular(parametros(), 12, '', false)->tela('principal');

    $etiqueta = number_format($justo, 1, ',', '.');

    igual("en {$etiqueta} cm caben {$u['piezas_antes']} por fila",
        $consumoJusto->piezas[0]->piezasPorFila, $u['piezas_antes']);
    igual("un milímetro más caben {$u['piezas_despues']}",
        $consumoPasado->piezas[0]->piezasPorFila, $u['piezas_despues']);

    $salto = ($consumoPasado->metrosBase / $consumoJusto->metrosBase - 1) * 100;

    cierto(
        "cruzar el borde de {$etiqueta} cm dispara el consumo",
        $salto > 20,
        sprintf('+%s %% con un solo milímetro', number_format($salto, 1, ',', '.'))
    );
}


// ---------------------------------------------------------------------
seccion('PRUEBA 3 · Cada pieza tiene sus propios bordes');
// ---------------------------------------------------------------------

// La manga mide medida + 2 igual que el cuerpo, así que sus bordes caen
// en los mismos valores de medida; lo que cambia es el rango consultado.
//   k = 5  ->  pieza 20,0 cm  ->  medida 18,0
//   k = 4  ->  pieza 25,0 cm  ->  medida 23,0
//   k = 3  ->  pieza 33,3 cm  ->  medida 31,3

$umbralesManga = $motor->umbralesDeMedida('ancho_manga', parametros(), 18.0, 34.0);

igual('encuentra 3 bordes para la manga', count($umbralesManga), 3);

if (count($umbralesManga) === 3) {
    igual('borde de 5 a 4 piezas en 18,0 cm', $umbralesManga[0]['medida_cm'], 18.0);
    igual('borde de 4 a 3 piezas en 23,0 cm', $umbralesManga[1]['medida_cm'], 23.0);
    igual('borde de 3 a 2 piezas en 31,3 cm', $umbralesManga[2]['medida_cm'], 31.3);
}

cierto(
    'los bordes del cuerpo y de la manga son independientes',
    $umbralesManga[0]['pieza_clave'] === 'manga',
    'cada pieza responde solo a su propia medida'
);

cierto(
    'una medida que solo afecta al alto no tiene bordes',
    $motor->umbralesDeMedida('alto_cuerpo', parametros(), 40.0, 80.0) === [],
    'el alto no cambia cuántas piezas caben a lo ancho'
);

cierto(
    'una medida inexistente no produce bordes',
    $motor->umbralesDeMedida('medida_inventada', parametros(), 10.0, 90.0) === []
);


// ---------------------------------------------------------------------
seccion('PRUEBA 4 · Los bordes salen ordenados y dentro del rango');
// ---------------------------------------------------------------------

$amplio = $motor->umbralesDeMedida('ancho_cuerpo', parametros(), 5.0, 99.0);

cierto('encuentra varios bordes en un rango amplio', count($amplio) >= 5, count($amplio) . ' bordes');

$ordenados = true;
$dentro    = true;

foreach ($amplio as $i => $u) {
    if ($i > 0 && $u['medida_cm'] < $amplio[$i - 1]['medida_cm']) {
        $ordenados = false;
    }

    if ($u['medida_cm'] < 5.0 || $u['medida_cm'] > 99.0) {
        $dentro = false;
    }
}

cierto('vienen ordenados de menor a mayor', $ordenados);
cierto('ninguno se sale del rango pedido', $dentro);

cierto(
    'un rango sin bordes devuelve vacío',
    $motor->umbralesDeMedida('ancho_cuerpo', parametros(), 34.0, 40.0) === [],
    'entre 34 y 40 cm no cambia nada: caben 2 en todo el tramo'
);

cierto(
    'un rango invertido devuelve vacío',
    $motor->umbralesDeMedida('ancho_cuerpo', parametros(), 60.0, 20.0) === []
);


// ---------------------------------------------------------------------
seccion('PRUEBA 5 · El ancho del rollo mueve los bordes');
// ---------------------------------------------------------------------

// Con tela de 1,50 m (148 cm útiles):
//   caben 2 hasta 148 ÷ 2 = 74,0 cm  -> medida 72,0
// Con tela de 1,20 m (118 cm útiles):
//   caben 2 hasta 118 ÷ 2 = 59,0 cm  -> medida 57,0
// Es el mismo patrón, otra tela, otro borde. Por eso las marcas se
// recalculan al cambiar de tela y no al mover el control.

$ancha = $motor->umbralesDeMedida(
    'ancho_cuerpo',
    ['principal' => new ParametrosTrazo(150.0, 0.90, 10.0, 1.0, 2.0, 3.0)],
    50.0,
    90.0
);

$angosta = $motor->umbralesDeMedida(
    'ancho_cuerpo',
    ['principal' => new ParametrosTrazo(120.0, 0.90, 10.0, 1.0, 2.0, 3.0)],
    50.0,
    90.0
);

igual('en tela de 1,50 m el borde 2→1 está en 72,0 cm', $ancha[count($ancha) - 1]['medida_cm'], 72.0);
igual('en tela de 1,20 m el mismo borde está en 57,0 cm', $angosta[count($angosta) - 1]['medida_cm'], 57.0);

cierto(
    'la tela angosta adelanta el borde',
    $angosta[count($angosta) - 1]['medida_cm'] < $ancha[count($ancha) - 1]['medida_cm'],
    '15 cm antes'
);


// ---------------------------------------------------------------------
seccion('PRUEBA 6 · Piezas por fila del tramo actual');
// ---------------------------------------------------------------------

$porFila = $motor->piezasPorFilaDe('ancho_cuerpo', parametros());

igual('con el cuerpo en 48 cm caben 2 por fila', $porFila['cuerpo'], 2);
cierto('solo informa de las piezas que dependen de esa medida',
    array_keys($porFila) === ['cuerpo']);

$motorAncho = MotorConsumo::desdeDefinicion(PIEZAS, array_merge(MEDIDAS, ['ancho_cuerpo' => 48.1]));
igual('con el cuerpo en 48,1 cm cabe 1 por fila',
    $motorAncho->piezasPorFilaDe('ancho_cuerpo', parametros())['cuerpo'], 1);


// ---------------------------------------------------------------------
echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. Los bordes coinciden con el consumo real." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
