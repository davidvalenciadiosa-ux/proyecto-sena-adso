<?php

declare(strict_types=1);

/**
 * TRAZO — Punto de entrada único.
 *
 * Todas las peticiones pasan por aquí. Tener un solo punto de entrada
 * permite aplicar en un solo sitio la sesión, las cabeceras de seguridad
 * y el control de acceso, en vez de repetirlos en cada archivo y
 * arriesgarse a olvidarlos en uno.
 *
 * Las rutas usan ?r= en lugar de URL bonitas a propósito: así el
 * proyecto corre en cualquier XAMPP recién instalado, sin depender de
 * mod_rewrite.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Controlador\ControladorApi;
use Trazo\Controlador\ControladorAuth;
use Trazo\Controlador\ControladorDisenador;
use Trazo\Controlador\ControladorFichas;
use Trazo\Controlador\ControladorInsumos;
use Trazo\Controlador\ControladorPanel;
use Trazo\Controlador\ControladorProducciones;
use Trazo\Controlador\ControladorTalleres;
use Trazo\Controlador\ControladorReferencias;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;

// Cabeceras de seguridad básicas.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');            // no se puede embeber en un iframe
header('Referrer-Policy: same-origin');

Sesion::iniciar();

$auth        = new ControladorAuth();
$referencias = new ControladorReferencias();
$insumos     = new ControladorInsumos();
$api         = new ControladorApi();
$fichasCtrl  = new ControladorFichas();
$producciones = new ControladorProducciones();
$disenador = new ControladorDisenador();
$panel     = new ControladorPanel();
$talleres  = new ControladorTalleres();

$enrutador = new Enrutador();

// --- Públicas --------------------------------------------------------
$enrutador->registrar('inicio',   [$auth, 'inicio'],   exigeSesion: false);
$enrutador->registrar('entrar',   [$auth, 'entrar'],   exigeSesion: false);
$enrutador->registrar('registro', [$auth, 'registro'], exigeSesion: false);

// El disenador publico es la puerta de entrada del sitio: sin cuenta,
// sin jerga. El precio que muestra sale del mismo motor que usa una
// marca registrada, no de una tabla de recargos.
$enrutador->registrar('disenar',          [$disenador, 'pagina'],   exigeSesion: false);
$enrutador->registrar('disenar/calcular', [$disenador, 'calcular'], exigeSesion: false);

// La ficha del taller: entra por token, sin cuenta y sin instalar nada.
// Es la única superficie del sistema abierta a internet.
$enrutador->registrar('ficha',         [$fichasCtrl, 'publica'], exigeSesion: false);
$enrutador->registrar('ficha/cotizar', [$fichasCtrl, 'cotizar'], exigeSesion: false);
$enrutador->registrar('ficha/pdf',     [$fichasCtrl, 'pdf'],     exigeSesion: false);

// --- Con sesión ------------------------------------------------------
$enrutador->registrar('salir', [$auth, 'salir']);

// El tablero. Antes, entrar con sesion llevaba a la lista de referencias:
// una lista no es un punto de entrada, es un archivador. Lo primero que
// tiene que aparecer es lo unico que caduca — las producciones vencidas.
$enrutador->registrar('panel', [$panel, 'tablero']);

// La agenda de talleres. Cierra D-10: hasta ahora producciones.taller_id
// quedaba siempre NULL porque no habia forma de crear un taller.
$enrutador->registrar('talleres',          [$talleres, 'lista']);
$enrutador->registrar('talleres/editar',   [$talleres, 'editar']);
$enrutador->registrar('talleres/guardar',  [$talleres, 'guardar']);
$enrutador->registrar('talleres/eliminar', [$talleres, 'eliminar']);

$enrutador->registrar('referencias',             [$referencias, 'lista']);
$enrutador->registrar('referencias/crear',       [$referencias, 'crear']);
$enrutador->registrar('referencias/editar',      [$referencias, 'editar']);
$enrutador->registrar('referencias/configurador', [$referencias, 'configurador']);
$enrutador->registrar('referencias/resultados',   [$referencias, 'resultados']);
$enrutador->registrar('referencias/fichas',         [$fichasCtrl, 'lista']);
$enrutador->registrar('referencias/fichas/emitir',  [$fichasCtrl, 'emitir']);
$enrutador->registrar('referencias/fichas/revocar', [$fichasCtrl, 'revocar']);
$enrutador->registrar('referencias/guardar',  [$referencias, 'guardar']);
$enrutador->registrar('referencias/eliminar', [$referencias, 'eliminar']);

$enrutador->registrar('insumos',        [$insumos, 'lista']);
$enrutador->registrar('insumos/precio', [$insumos, 'precio']);
$enrutador->registrar('insumos/crear',  [$insumos, 'crear']);

// --- API del configurador --------------------------------------------
// Dos endpoints separados: el consumo responde a cada movimiento, el
// costo se pide después. Ver ControladorApi.
$enrutador->registrar('api/consumo', [$api, 'consumo']);
$enrutador->registrar('api/costo',   [$api, 'costo']);

// --- Producciones y consumo real -------------------------------------
// El cierre por token NO exige sesion: la fecha pactada ya esta en el
// sistema, asi que ese dia se manda el enlace y solo hay que escribir un
// numero. Si registrar el consumo cuesta trabajo, no se registra — y sin
// ese dato la calibracion no existe y TRAZO es una calculadora mas.
$enrutador->registrar("produccion/cierre",    [$producciones, "cierre"],    exigeSesion: false);
$enrutador->registrar("produccion/registrar", [$producciones, "registrar"], exigeSesion: false);

$enrutador->registrar("producciones",             [$producciones, "lista"]);
$enrutador->registrar("referencias/producciones", [$producciones, "lista"]);
$enrutador->registrar("referencias/calibracion",  [$producciones, "calibracion"]);
$enrutador->registrar("produccion/abrir",         [$producciones, "abrir"]);
$enrutador->registrar("produccion/cancelar",      [$producciones, "cancelar"]);
$enrutador->registrar("produccion/excluir",       [$producciones, "excluir"]);

try {
    $enrutador->despachar((string) ($_GET['r'] ?? 'inicio'));
} catch (Throwable $e) {
    $configuracion = require TRAZO_RAIZ . '/config/config.php';

    if ($configuracion['app']['depurar'] ?? false) {
        throw $e;
    }

    error_log('TRAZO: ' . $e->getMessage());
    http_response_code(500);

    Vista::render('error', [
        'codigo'  => 500,
        'mensaje' => 'Algo salió mal. Vuelve a intentarlo.',
    ], 'Error · TRAZO');
}
