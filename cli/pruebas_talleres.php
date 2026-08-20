<?php

declare(strict_types=1);

/**
 * MOLDE — Pruebas de la agenda de talleres (fase D).
 *
 *     C:\xampp\php\php.exe cli\pruebas_talleres.php
 *
 * Cierra D-10: hasta ahora `producciones.taller_id` quedaba siempre en
 * NULL porque no existía forma de crear un taller, y el nombre viajaba
 * como texto libre dentro de `notas`.
 *
 * Lo que interesa comprobar no es que el SQL «funcione», sino cuatro
 * reglas que si se rompen no dan error visible:
 *
 *   1. El aislamiento por marca, también aquí.
 *   2. Que los talleres semilla se vean pero no se toquen.
 *   3. Que un taller con producciones NO se pueda borrar: si desaparece,
 *      la pantalla de dispersión deja de poder decir dónde se hizo cada
 *      producción, que es requisito de D-18.
 *   4. Que la puntualidad salga del histórico y no de una nota.
 *
 * Corre dentro de una transacción que se revierte al final.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Nucleo\BaseDatos;
use Trazo\Repositorio\RepositorioTalleres;
use Trazo\Repositorio\RepositorioUsuarios;

$total  = 0;
$fallos = 0;

function seccion(string $t): void { echo PHP_EOL . $t . PHP_EOL . str_repeat('=', 72) . PHP_EOL; }

function cierto(string $t, bool $c, string $d = ''): void {
    global $total, $fallos;
    $total++;
    if (!$c) { $fallos++; }
    printf("  [%s]  %-52s %s\n", $c ? ' OK ' : 'FALLA', $t, $d);
}

echo str_repeat('=', 72) . PHP_EOL;
echo 'MOLDE · Pruebas de la agenda de talleres · Fase D' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;

BaseDatos::iniciarTransaccion();

try {
    $usuarios = new RepositorioUsuarios();
    $repo     = new RepositorioTalleres();
    $sufijo   = bin2hex(random_bytes(4));

    [, $marcaA] = $usuarios->registrar('Ana', "ana.t.{$sufijo}@prueba.local", 'contrasena123', "Marca A {$sufijo}");
    [, $marcaB] = $usuarios->registrar('Beto', "beto.t.{$sufijo}@prueba.local", 'contrasena123', "Marca B {$sufijo}");

    // -----------------------------------------------------------------
    seccion('1 · El catálogo compartido se ve, pero no es de nadie');
    // -----------------------------------------------------------------

    $deA = $repo->todos($marcaA);

    cierto('la marca ve los talleres semilla', count($deA) >= 2, count($deA) . ' talleres');

    $semilla = null;

    foreach ($deA as $t) {
        if (!$t['propio']) { $semilla = $t; break; }
    }

    cierto('hay al menos un taller del catálogo', $semilla !== null, $semilla['nombre'] ?? '');
    cierto('el taller del catálogo NO se marca como propio', $semilla !== null && !$semilla['propio']);

    cierto('un taller semilla no se puede editar',
        !$repo->actualizar($marcaA, (int) $semilla['id'], [
            'nombre' => 'Secuestrado', 'ciudad' => 'X', 'contacto' => '', 'telefono' => '',
        ]),
        'actualizar() devuelve false');

    cierto('y sigue llamándose igual',
        $repo->buscar($marcaA, (int) $semilla['id'])['nombre'] === $semilla['nombre']);

    cierto('un taller semilla no se puede borrar',
        !$repo->eliminar($marcaA, (int) $semilla['id']));

    // -----------------------------------------------------------------
    seccion('2 · Alta, edición y baja de un taller propio');
    // -----------------------------------------------------------------

    $id = $repo->crear($marcaA, [
        'nombre'   => 'Confecciones Nélson',
        'ciudad'   => 'Itagüí',
        'contacto' => 'Nélson Ruiz',
        'telefono' => '300 123 4567',
    ]);

    cierto('se crea y devuelve un id', $id > 0, "id {$id}");

    $t = $repo->buscar($marcaA, $id);

    cierto('se guarda con tildes intactas', $t['nombre'] === 'Confecciones Nélson', $t['nombre']);
    cierto('la ciudad con diéresis también', $t['ciudad'] === 'Itagüí', $t['ciudad']);
    cierto('queda marcado como propio', $t['propio']);
    cierto('sin producciones, sin histórico', $t['puntualidad'] === null);

    cierto('se edita', $repo->actualizar($marcaA, $id, [
        'nombre' => 'Confecciones El Poblado 2', 'ciudad' => 'Sabaneta',
        'contacto' => 'Nélson R.', 'telefono' => '300 999 0000',
    ]));

    $t = $repo->buscar($marcaA, $id);

    cierto('el nombre cambió', $t['nombre'] === 'Confecciones El Poblado 2', $t['nombre']);
    cierto('la ciudad cambió', $t['ciudad'] === 'Sabaneta', $t['ciudad']);

    // La ciudad vacía cae al valor por defecto, no a cadena vacía: una
    // agenda sin ciudad no sirve para nada.
    $repo->actualizar($marcaA, $id, ['nombre' => 'Sin ciudad', 'ciudad' => '', 'contacto' => '', 'telefono' => '']);
    cierto('sin ciudad, se pone Medellín por defecto',
        $repo->buscar($marcaA, $id)['ciudad'] === 'Medellín');

    cierto('se borra si no tiene producciones', $repo->eliminar($marcaA, $id));
    cierto('y deja de existir', $repo->buscar($marcaA, $id) === null);

    // -----------------------------------------------------------------
    seccion('3 · Aislamiento por marca');
    // -----------------------------------------------------------------

    $idA = $repo->crear($marcaA, ['nombre' => 'Taller privado de A', 'ciudad' => 'Bello', 'contacto' => '', 'telefono' => '']);

    cierto('A ve su propio taller', $repo->buscar($marcaA, $idA) !== null);
    cierto('B NO lo ve', $repo->buscar($marcaB, $idA) === null);

    $nombresDeB = array_column($repo->todos($marcaB), 'nombre');
    cierto('no aparece en la lista de B', !in_array('Taller privado de A', $nombresDeB, true));

    cierto('B no lo puede editar',
        !$repo->actualizar($marcaB, $idA, ['nombre' => 'Robado', 'ciudad' => '', 'contacto' => '', 'telefono' => '']));
    cierto('B no lo puede borrar', !$repo->eliminar($marcaB, $idA));
    cierto('y sigue intacto',
        $repo->buscar($marcaA, $idA)['nombre'] === 'Taller privado de A');

    cierto('en paraElegir() de B tampoco está',
        !in_array('Taller privado de A', array_column($repo->paraElegir($marcaB), 'nombre'), true));

    // -----------------------------------------------------------------
    seccion('4 · Un taller con producciones no se borra');
    // -----------------------------------------------------------------
    // Es requisito de D-18: la pantalla de dispersión tiene que poder
    // enlazar a las producciones concretas CON SU TALLER. Si el taller se
    // puede borrar, ese enlace apunta al vacío.

    $refId = (int) BaseDatos::valor(
        'SELECT id FROM referencias WHERE marca_id = ? LIMIT 1', [$marcaA]
    );

    if ($refId === 0) {
        // La marca recién creada no tiene referencias: se hace una mínima.
        BaseDatos::consultar(
            'INSERT INTO referencias (marca_id, tipo_prenda_id, nombre) VALUES (?,1,?)',
            [$marcaA, "Referencia {$sufijo}"]
        );
        $refId = (int) BaseDatos::conexion()->lastInsertId();
    }

    BaseDatos::consultar(
        "INSERT INTO producciones
            (referencia_id, taller_id, tipo_prenda_id, unidades_planeadas, curva_tallas,
             fecha_creada, fecha_pactada, fecha_entregada,
             consumo_estimado_base_m, factor_aplicado, consumo_estimado_m, consumo_real_m,
             estado, token_cierre)
         VALUES (?,?,1,50,'{\"M\":50}',CURDATE(),'2026-01-10','2026-01-15',50,1,50,52,'entregada',?)",
        [$refId, $idA, bin2hex(random_bytes(16))]
    );

    cierto('el repositorio detecta que tiene producciones', $repo->tieneProducciones($idA));
    cierto('y por eso NO se borra', !$repo->eliminar($marcaA, $idA));
    cierto('sigue en la agenda', $repo->buscar($marcaA, $idA) !== null);

    // -----------------------------------------------------------------
    seccion('5 · La puntualidad sale del histórico, no de una nota');
    // -----------------------------------------------------------------
    // Con una sola entrega no se dice nada: una entrega no distingue una
    // costumbre de una casualidad. Es la misma regla de la calibración.

    $conUna = null;

    foreach ($repo->todos($marcaA) as $t) {
        if ((int) $t['id'] === $idA) { $conUna = $t; }
    }

    cierto('cuenta la producción entregada', (int) $conUna['entregadas'] === 1, (string) $conUna['entregadas']);
    cierto('la cuenta como entregada tarde', (int) $conUna['tarde'] === 1, (string) $conUna['tarde']);
    cierto('con una sola entrega NO emite juicio', $conUna['puntualidad'] === null);

    // Segunda entrega, esta a tiempo.
    BaseDatos::consultar(
        "INSERT INTO producciones
            (referencia_id, taller_id, tipo_prenda_id, unidades_planeadas, curva_tallas,
             fecha_creada, fecha_pactada, fecha_entregada,
             consumo_estimado_base_m, factor_aplicado, consumo_estimado_m, consumo_real_m,
             estado, token_cierre)
         VALUES (?,?,1,50,'{\"M\":50}',CURDATE(),'2026-02-10','2026-02-08',50,1,50,51,'entregada',?)",
        [$refId, $idA, bin2hex(random_bytes(16))]
    );

    $conDos = null;

    foreach ($repo->todos($marcaA) as $t) {
        if ((int) $t['id'] === $idA) { $conDos = $t; }
    }

    cierto('con dos entregas ya dice algo', $conDos['puntualidad'] !== null, (string) $conDos['puntualidad']);
    cierto('y dice un hecho, no una nota',
        str_contains((string) $conDos['puntualidad'], '1 de 2'),
        (string) $conDos['puntualidad']);
    cierto('no hay ninguna estrella ni calificación',
        !str_contains((string) $conDos['puntualidad'], '★')
        && !array_key_exists('calificacion', $conDos)
        && !array_key_exists('es_patrocinado', $conDos));

    // -----------------------------------------------------------------
    seccion('6 · El histórico es de cada marca, no del taller');
    // -----------------------------------------------------------------
    // Un taller compartido puede tener un historial distinto con cada
    // marca, y eso es correcto: es la experiencia de esa marca.

    $semillaDeA = $semillaDeB = null;

    foreach ($repo->todos($marcaA) as $t) {
        if ((int) $t['id'] === (int) $semilla['id']) { $semillaDeA = $t; }
    }
    foreach ($repo->todos($marcaB) as $t) {
        if ((int) $t['id'] === (int) $semilla['id']) { $semillaDeB = $t; }
    }

    cierto('las dos marcas ven el mismo taller semilla',
        $semillaDeA !== null && $semillaDeB !== null);
    cierto('y las producciones de A no aparecen en el histórico de B',
        (int) $semillaDeB['producciones'] === 0);

} finally {
    BaseDatos::revertir();
}

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. La agenda aísla por marca, respeta el" . PHP_EOL;
    echo "catálogo y no deja borrar historia. Los datos de prueba se revirtieron." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
