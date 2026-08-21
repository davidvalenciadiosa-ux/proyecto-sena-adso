<?php

declare(strict_types=1);

/**
 * MOLDE — Verificación de las cifras de cabecera.
 *
 *     C:\xampp\php\php.exe cli\verificar_cifras.php
 *
 * El proyecto lleva tres números en la portada de todos sus documentos.
 * Los va a preguntar un jurado. Este script los vuelve a calcular con el
 * motor y comprueba que salgan exactos.
 *
 * ---------------------------------------------------------------------
 * POR QUÉ EXISTE ESTE ARCHIVO
 * ---------------------------------------------------------------------
 * El 20 de agosto de 2026 se auditaron estas cifras y se concluyó que dos
 * de ellas «no reproducían». Era falso: se estaban comparando contra el
 * punto de partida equivocado.
 *
 *   - El salto se midió desde «holgada» cuando el proyecto lo mide desde
 *     «normal», que es el corte por defecto y el punto de partida natural.
 *   - La pérdida se buscó en el diseñador público cuando sale de una
 *     referencia guardada, por la vía con sesión.
 *
 * Una cifra sin su procedencia no se puede verificar: se puede refutar
 * por accidente. Por eso ahora cada comprobación dice de dónde sale.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Nucleo\BaseDatos;
use Trazo\Servicio\ContextoReferencia;
use Trazo\Servicio\Disenador;

$total  = 0;
$fallos = 0;

function seccion(string $t): void { echo PHP_EOL . $t . PHP_EOL . str_repeat('=', 72) . PHP_EOL; }

function comprobar(string $t, float $obtenido, float $esperado, float $tolerancia, string $unidad): void {
    global $total, $fallos;
    $total++;
    $ok = abs($obtenido - $esperado) <= $tolerancia;
    if (!$ok) { $fallos++; }
    printf("  [%s]  %-42s esperado %s · obtenido %s\n",
        $ok ? ' OK ' : 'FALLA', $t,
        number_format($esperado, $unidad === '%' ? 1 : 0, ',', '.') . " {$unidad}",
        number_format($obtenido, $unidad === '%' ? 1 : 0, ',', '.') . " {$unidad}");
}

$dis = new Disenador();

/** Metros totales de una configuración del diseñador público. */
$metros = static function (int $tela, string $corte) use ($dis): float {
    $e = $dis->porDefecto('camiseta');
    $e['tela']  = $tela;
    $e['corte'] = $corte;
    return array_sum($dis->calcular($e)['costeo']->metrosPorRol);
};

// ---------------------------------------------------------------------
seccion('1 · EL SALTO DE TELA AL PASAR DE NORMAL A OVERSIZE');
// ---------------------------------------------------------------------
echo '  Origen: diseñador público · camiseta · 50 unidades · desde el corte' . PHP_EOL;
echo '  por defecto, que es «normal».' . PHP_EOL . PHP_EOL;

foreach ([1 => ['1,50 m', 2.1], 2 => ['1,20 m', 80.7]] as $tela => [$etiqueta, $esperado]) {
    $salto = ($metros($tela, 'oversize') / $metros($tela, 'normal') - 1) * 100;
    comprobar("rollo de {$etiqueta}", $salto, $esperado, 0.1, '%');
}

echo PHP_EOL . '  El mismo cambio de diseño, treinta y ocho veces más caro en tela' . PHP_EOL;
echo '  según el ancho del rollo. Eso es lo que una tabla de recargos no' . PHP_EOL;
echo '  puede representar: no depende de la opción, depende de si las' . PHP_EOL;
echo '  piezas siguen cabiendo.' . PHP_EOL;

// ---------------------------------------------------------------------
seccion('2 · LA MATRIZ COMPLETA, PARA QUE NO SE VUELVA A COMPARAR MAL');
// ---------------------------------------------------------------------

$cortes = ['entallada', 'normal', 'holgada', 'oversize'];

foreach ([1 => '1,50 m', 2 => '1,20 m'] as $tela => $etiqueta) {
    echo PHP_EOL . "  Rollo de {$etiqueta} · variación de tela entre cortes" . PHP_EOL;
    printf('  %-11s', 'de \\ a');
    foreach ($cortes as $c) { printf('%12s', $c); }
    echo PHP_EOL;

    $m = [];
    foreach ($cortes as $c) { $m[$c] = $metros($tela, $c); }

    foreach ($cortes as $a) {
        printf('  %-11s', $a);
        foreach ($cortes as $b) { printf('%11.1f%%', ($m[$b] / $m[$a] - 1) * 100); }
        echo PHP_EOL;
    }
}

// ---------------------------------------------------------------------
seccion('3 · LO QUE SE DEJA DE GANAR CON PRECIO ÚNICO');
// ---------------------------------------------------------------------
echo '  Origen: la referencia guardada «Oversize negra», 50 unidades, por' . PHP_EOL;
echo '  la zona con sesión. NO sale del diseñador público.' . PHP_EOL . PHP_EOL;

$fila = BaseDatos::consultar(
    'SELECT id, marca_id, nombre FROM referencias WHERE nombre = ? LIMIT 1',
    ['Oversize negra']
)->fetch();

if ($fila === false) {
    echo '  [AVISO]  No existe la referencia «Oversize negra» en esta base.' . PHP_EOL;
    echo '           Se carga con sql\\02_semillas.sql.' . PHP_EOL;
} else {
    $ctx    = ContextoReferencia::cargar((int) $fila['marca_id'], (int) $fila['id']);
    $costeo = $ctx->motorCostos()->calcular(
        $ctx->piezas(), $ctx->medidasPorTalla(), $ctx->curva(), $ctx->parametrosPorRol()
    );

    comprobar('pérdida por precio único', $costeo->perdidaPorPrecioUnico(), 218517, 1, '$');
    comprobar('unidades del lote', (float) $costeo->unidadesTotales, 50, 0, 'u');

    echo PHP_EOL . '  Las tallas grandes cruzan el escalón antes que las pequeñas. Si la' . PHP_EOL;
    echo '  marca cobra lo mismo por todas, las grandes se venden por debajo de' . PHP_EOL;
    echo '  su costo y las pequeñas pagan la diferencia.' . PHP_EOL;
}

// ---------------------------------------------------------------------
seccion('4 · EL HOODIE: DOS TELAS SOBRE DOS ROLLOS DISTINTOS');
// ---------------------------------------------------------------------

$h = $dis->calcular($dis->porDefecto('hoodie'));

echo '  Origen: diseñador público · hoodie · 50 unidades' . PHP_EOL . PHP_EOL;

foreach ($h['costeo']->metrosPorRol as $rol => $m) {
    printf("  %-12s %8.2f m\n", $rol, $m);
}

$total++;
$ok = count($h['costeo']->metrosPorRol) === 2;
if (!$ok) { $fallos++; }
printf("  [%s]  la prenda consume dos telas, no una\n", $ok ? ' OK ' : 'FALLA');

printf("\n  Costo por unidad: \$%s · lote de 50: \$%s\n",
    number_format($h['costeo']->costoPromedioPonderado, 0, ',', '.'),
    number_format($h['costeo']->inversionTotal, 0, ',', '.'));

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. Las cifras de los documentos salen" . PHP_EOL;
    echo 'del motor, y cada una dice de dónde.' . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
