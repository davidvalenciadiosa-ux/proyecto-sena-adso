<?php

declare(strict_types=1);

/**
 * TRAZO — Arranque común.
 *
 * Todo punto de entrada (scripts de CLI y páginas web) incluye este
 * archivo primero.
 *
 * Composer todavía no es indispensable: la única dependencia externa
 * del proyecto es Dompdf y solo se necesita en la fase 6. Por eso, si
 * vendor/autoload.php no existe, se registra un autocargador PSR-4
 * propio para el espacio de nombres Trazo\. Así las fases 1 y 2 se
 * pueden probar en CLI sin instalar nada.
 */

const TRAZO_RAIZ = __DIR__;

$autoloadComposer = TRAZO_RAIZ . '/vendor/autoload.php';

if (is_file($autoloadComposer)) {
    require $autoloadComposer;
} else {
    spl_autoload_register(static function (string $clase): void {
        $prefijo = 'Trazo\\';

        if (!str_starts_with($clase, $prefijo)) {
            return;
        }

        $relativa = substr($clase, strlen($prefijo));
        $ruta = TRAZO_RAIZ . '/src/' . str_replace('\\', '/', $relativa) . '.php';

        if (is_file($ruta)) {
            require $ruta;
        }
    });
}

// Zona horaria: todas las fechas de producción son de Colombia.
$configuracion = require TRAZO_RAIZ . '/config/config.php';
date_default_timezone_set($configuracion['app']['zona_horaria'] ?? 'America/Bogota');

// En desarrollo los errores se muestran; en producción se ocultan y se registran.
if (($configuracion['app']['depurar'] ?? false) === true) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
