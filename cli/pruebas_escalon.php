<?php

declare(strict_types=1);

/**
 * MOLDE — Pruebas del eje del escalón (fase B).
 *
 *     C:\xampp\php\php.exe cli\pruebas_escalon.php
 *
 * Es la suite que sostiene el argumento del proyecto en la puerta de
 * entrada. Verifica que el eje diga la verdad, que la verdad cambie con
 * el ancho del rollo, y que dibujarlo no altere ni un peso del costo.
 *
 * No escribe en la base de datos: solo lee catálogo e insumos.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Servicio\Disenador;
use Trazo\Servicio\EjeEscalon;

$total  = 0;
$fallos = 0;

function seccion(string $t): void { echo PHP_EOL . $t . PHP_EOL . str_repeat('=', 72) . PHP_EOL; }

function cierto(string $t, bool $c, string $d = ''): void {
    global $total, $fallos;
    $total++;
    if (!$c) { $fallos++; }
    printf("  [%s]  %-52s %s\n", $c ? ' OK ' : 'FALLA', $t, $d);
}

$dis = new Disenador();
$eje = new EjeEscalon();

/** Elecciones por defecto con la tela y el corte que se pidan. */
$con = static function (int $tela, string $corte, int $cantidad = 50) use ($dis): array {
    $e = $dis->porDefecto();
    $e['tela']     = $tela;
    $e['corte']    = $corte;
    $e['cantidad'] = $cantidad;
    return $e;
};

// ---------------------------------------------------------------------
seccion('1 · El eje se arma');
// ---------------------------------------------------------------------

$ancho   = $eje->para($con(1, 'holgada'));   // jersey, rollo de 1,50 m
$angosto = $eje->para($con(2, 'holgada'));   // jersey, rollo de 1,20 m

cierto('el eje existe para el rollo ancho', $ancho !== null);
cierto('el eje existe para el rollo angosto', $angosto !== null);

if ($ancho === null || $angosto === null) {
    echo PHP_EOL . 'Sin eje no hay nada que probar.' . PHP_EOL;
    exit(1);
}

cierto('el rollo ancho mide 150 cm', abs($ancho['ancho_rollo_cm'] - 150.0) < 0.01,
    $ancho['ancho_rollo_cm'] . ' cm');
cierto('el rollo angosto mide 120 cm', abs($angosto['ancho_rollo_cm'] - 120.0) < 0.01,
    $angosto['ancho_rollo_cm'] . ' cm');

cierto('hay una ficha por opción de corte', count($ancho['fichas']) === 4,
    count($ancho['fichas']) . ' fichas');

// Las fichas son coordenadas, no categorías: van en orden por la regla.
$posiciones = array_column($ancho['fichas'], 'posicion');
$ordenadas  = $posiciones;
sort($ordenadas);
cierto('las fichas están ordenadas sobre la regla', $posiciones === $ordenadas,
    implode(' < ', array_map(static fn ($p) => $p . '%', $posiciones)));

cierto('todas caen dentro de la regla',
    min($posiciones) >= 0 && max($posiciones) <= 100);

// ---------------------------------------------------------------------
seccion('2 · El ancho del rollo cambia dónde cae el escalón');
// ---------------------------------------------------------------------
// Es la demostración entera del producto. Si esto falla, el argumento
// del proyecto deja de ser cierto.

$marcasAncho   = array_map(
    static fn (array $m): string => $m['talla'] . '@' . $m['medida_cm'],
    $ancho['marcas']
);
$marcasAngosto = array_map(
    static fn (array $m): string => $m['talla'] . '@' . $m['medida_cm'],
    $angosto['marcas']
);

cierto('el rollo ancho y el angosto NO dan las mismas marcas',
    $marcasAncho !== $marcasAngosto,
    count($marcasAncho) . ' contra ' . count($marcasAngosto) . ' marcas');

cierto('en el rollo angosto cruzan más tallas',
    count($angosto['marcas']) > count($ancho['marcas']));

// En el rollo de 1,20 m las cuatro tallas cruzan dentro del rango de
// opciones: por eso ahí elegir el corte es una decisión cara.
$tallasAngosto = array_values(array_unique(array_column($angosto['marcas'], 'talla')));
cierto('en el rollo angosto cruzan las cuatro tallas', count($tallasAngosto) === 4,
    implode(', ', $tallasAngosto));

// ---------------------------------------------------------------------
seccion('3 · Las tallas grandes cruzan antes');
// ---------------------------------------------------------------------
// La XL suma más centímetros al pecho, así que alcanza el límite del
// rollo con una elección MENOR del usuario. Es la razón aritmética de que
// las tallas grandes salgan más caras, y tiene que verse en el orden.

$porTalla = [];

foreach ($angosto['marcas'] as $m) {
    $porTalla[$m['talla']] = $m['medida_cm'];
}

cierto('cada talla cruza en un punto distinto',
    count(array_unique($porTalla)) === count($porTalla),
    implode(' · ', array_map(
        static fn ($t, $v) => "$t: $v cm",
        array_keys($porTalla), $porTalla
    )));

$orden = ['XL', 'L', 'M', 'S'];
$bien  = true;

for ($i = 0; $i < count($orden) - 1; $i++) {
    $a = $porTalla[$orden[$i]] ?? null;
    $b = $porTalla[$orden[$i + 1]] ?? null;

    if ($a === null || $b === null || $a >= $b) {
        $bien = false;
    }
}

cierto('el orden es XL < L < M < S', $bien,
    'la XL cruza primero porque es la que más pecho suma');

// ---------------------------------------------------------------------
seccion('4 · El salto de tela es el mismo que calcula el motor');
// ---------------------------------------------------------------------
// La insignia de cada ficha no puede decir un número distinto al que
// sale del costeo. Se compara contra Disenador::calcular(), que es la
// vía larga y verdadera.

foreach ([1 => 'ancho', 2 => 'angosto'] as $telaId => $nombre) {
    $r = $eje->para($con($telaId, 'holgada'));

    $metrosBase = array_sum(
        $dis->calcular($con($telaId, 'holgada'))['costeo']->metrosPorRol
    );

    foreach ($r['fichas'] as $f) {
        if ($f['salto_pct'] === null) {
            continue;
        }

        $metros = array_sum(
            $dis->calcular($con($telaId, $f['clave']))['costeo']->metrosPorRol
        );

        $esperado = round(($metros / $metrosBase - 1) * 100, 1);

        cierto(
            sprintf('rollo %s · %s coincide con el motor', $nombre, $f['nombre']),
            abs($f['salto_pct'] - $esperado) < 0.15,
            sprintf('eje %+.1f %%  motor %+.1f %%', $f['salto_pct'], $esperado)
        );
    }
}

// ---------------------------------------------------------------------
seccion('5 · Dibujar el eje no cambia ni un peso');
// ---------------------------------------------------------------------
// El eje solo mide. Si al calcularlo se moviera el costo, sería que
// alguien metió un efecto donde no debía.

foreach ([1, 2] as $telaId) {
    $antes = $dis->calcular($con($telaId, 'holgada'));
    $eje->para($con($telaId, 'holgada'));
    $luego = $dis->calcular($con($telaId, 'holgada'));

    cierto(
        "rollo $telaId · el costo por unidad no se movió",
        abs($antes['costeo']->costoPromedioPonderado - $luego['costeo']->costoPromedioPonderado) < 0.01
    );
    cierto(
        "rollo $telaId · la inversión no se movió",
        abs($antes['costeo']->inversionTotal - $luego['costeo']->inversionTotal) < 0.01
    );
    cierto(
        "rollo $telaId · los metros no se movieron",
        abs(array_sum($antes['costeo']->metrosPorRol) - array_sum($luego['costeo']->metrosPorRol)) < 0.001
    );
}

// ---------------------------------------------------------------------
seccion('6 · La regla contiene a todas las opciones');
// ---------------------------------------------------------------------

foreach ([1, 2] as $telaId) {
    $r = $eje->para($con($telaId, 'normal'));

    $valores = array_column($r['fichas'], 'valor_cm');

    cierto("rollo $telaId · la regla empieza antes de la opción más angosta",
        $r['min_cm'] < min($valores), $r['min_cm'] . ' < ' . min($valores));
    cierto("rollo $telaId · la regla termina después de la más ancha",
        $r['max_cm'] > max($valores), $r['max_cm'] . ' > ' . max($valores));

    $fuera = array_filter(
        $r['marcas'],
        static fn (array $m): bool => $m['posicion'] < 0 || $m['posicion'] > 100
    );

    cierto("rollo $telaId · ninguna marca se sale del dibujo", $fuera === []);
}

// ---------------------------------------------------------------------
seccion('7 · Cada marca dice de qué pieza habla');
// ---------------------------------------------------------------------

$sinPieza = array_filter(
    $angosto['marcas'],
    static fn (array $m): bool => empty($m['piezas'])
);

cierto('todas las marcas nombran su pieza', $sinPieza === []);

$primera = $angosto['marcas'][0] ?? null;

cierto('la marca dice cuántas piezas caben antes y después',
    $primera !== null
    && $primera['piezas_antes'] > $primera['piezas_despues']
    && $primera['piezas_despues'] >= 0,
    $primera === null ? '' : $primera['piezas_antes'] . ' → ' . $primera['piezas_despues'] . ' por fila');

// ---------------------------------------------------------------------
seccion('8 · El hoodie: dos telas sobre dos rollos distintos');
// ---------------------------------------------------------------------
// Es la prueba de que el tipo de prenda dejó de estar quemado. Hasta la
// fase C, Disenador llamaba a tipoPrenda(1), medidasBase(1), piezas(1) y
// deltasPorTalla(1): solo existía la camiseta.

$hoodie = $dis->porDefecto('hoodie');

cierto('el hoodie no pregunta por la manga',
    !isset($hoodie['manga']),
    'un hoodie siempre es de manga larga');

cierto('el hoodie trae bolsillo canguro por defecto',
    ($hoodie['bolsillo'] ?? '') === 'si');

cierto('y solo se ofrece en felpa', (int) $hoodie['tela'] === 3,
    'tela ' . $hoodie['tela']);

$rh = $dis->calcular($hoodie);

cierto('consume DOS telas, no una', count($rh['costeo']->metrosPorRol) === 2,
    implode(' + ', array_keys($rh['costeo']->metrosPorRol)));

cierto('una de ellas es el rib', isset($rh['costeo']->metrosPorRol['rib']));

cierto('las dos consumen metros de verdad',
    ($rh['costeo']->metrosPorRol['principal'] ?? 0) > 0
    && ($rh['costeo']->metrosPorRol['rib'] ?? 0) > 0,
    sprintf('%.2f m de felpa · %.2f m de rib',
        $rh['costeo']->metrosPorRol['principal'] ?? 0,
        $rh['costeo']->metrosPorRol['rib'] ?? 0));

// Un hoodie cuesta bastante más que una camiseta: más tela, tela más
// cara, dos telas y más confección. Si algún día esto se invierte, es que
// algo se rompió.
$rc = $dis->calcular($dis->porDefecto('camiseta'));

cierto('cuesta más que una camiseta',
    $rh['costeo']->costoPromedioPonderado > $rc['costeo']->costoPromedioPonderado * 1.5,
    sprintf('hoodie $%s contra camiseta $%s',
        number_format($rh['costeo']->costoPromedioPonderado, 0, ',', '.'),
        number_format($rc['costeo']->costoPromedioPonderado, 0, ',', '.')));

// ---------------------------------------------------------------------
seccion('9 · El eje respeta la prenda');
// ---------------------------------------------------------------------
// Un hoodie holgado no mide lo mismo que una camiseta holgada, así que
// el eje tampoco puede ser el mismo. Antes de la fase C, EjeEscalon leía
// siempre las opciones de la camiseta.

$ejeH = $eje->para($hoodie);
$ejeC = $eje->para($dis->porDefecto('camiseta'));

cierto('el hoodie tiene su propio eje', $ejeH !== null);

cierto('se traza sobre el rollo de la felpa',
    abs($ejeH['ancho_rollo_cm'] - 180.0) < 0.01,
    $ejeH['ancho_rollo_cm'] . ' cm');

cierto('el eje avisa de que la prenda lleva más de una tela',
    $ejeH['varias_telas'] === true);
cierto('y el de la camiseta, de que lleva una sola',
    $ejeC['varias_telas'] === false);

$anchosH = array_column($ejeH['fichas'], 'valor_cm');
$anchosC = array_column($ejeC['fichas'], 'valor_cm');

cierto('las medidas del hoodie NO son las de la camiseta',
    $anchosH !== $anchosC,
    implode('/', $anchosH) . ' contra ' . implode('/', $anchosC));

cierto('el hoodie parte de un pecho más ancho',
    min($anchosH) > min($anchosC),
    min($anchosH) . ' cm contra ' . min($anchosC) . ' cm');

cierto('los saltos del hoodie salen calculados',
    count(array_filter(
        $ejeH['fichas'],
        static fn (array $f): bool => $f['salto_pct'] !== null
    )) === count($ejeH['fichas']));

// ---------------------------------------------------------------------
seccion('10 · Cambiar de prenda no contamina la otra');
// ---------------------------------------------------------------------
// sanear() resuelve la prenda PRIMERO, porque de ella depende qué
// preguntas existen. Pedir un hoodie con manga de camiseta no es un error
// que haya que reportar: es una opción que no existe.

$mezcla = $dis->sanear([
    'prenda' => 'hoodie',
    'manga'  => 'sisa',        // no existe en un hoodie
    'tela'   => 1,             // jersey: no se ofrece para hoodie
    'corte'  => 'oversize',
]);

cierto('la manga inventada se descarta', !isset($mezcla['manga']));
cierto('la tela que no aplica cae en la de la prenda', (int) $mezcla['tela'] === 3,
    'tela ' . $mezcla['tela']);
cierto('lo que sí aplica se respeta', $mezcla['corte'] === 'oversize');

$vuelta = $dis->sanear(['prenda' => 'camiseta', 'corte' => 'oversize']);

cierto('al volver a la camiseta reaparece la manga', isset($vuelta['manga']));
cierto('y su tela por defecto es el jersey', (int) $vuelta['tela'] === 1);

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. El eje dice lo mismo que el motor," . PHP_EOL;
    echo "y cambia cuando cambia el rollo." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
