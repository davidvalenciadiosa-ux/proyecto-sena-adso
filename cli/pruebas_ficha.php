<?php
declare(strict_types=1);
/**
 * TRAZO — Pruebas de la ficha técnica (fase 6).
 *     C:\xampp\php\php.exe cli\pruebas_ficha.php
 * Corre dentro de una transacción que se revierte al final.
 */
require __DIR__ . '/../bootstrap.php';

use Trazo\Nucleo\BaseDatos;
use Trazo\Repositorio\RepositorioFichas;
use Trazo\Servicio\{ContextoReferencia, GeneradorFicha, FichaPdf};

$total = 0; $fallos = 0;
function seccion(string $t): void { echo PHP_EOL . $t . PHP_EOL . str_repeat('=', 72) . PHP_EOL; }
function cierto(string $t, bool $c, string $d = ''): void {
    global $total, $fallos; $total++; if (!$c) { $fallos++; }
    printf("  %-7s %-48s %s%s", $c ? '[ OK ]' : '[FALLA]', $t, $d, PHP_EOL);
}

echo str_repeat('=', 72) . PHP_EOL . 'TRAZO · Pruebas de ficha técnica · Fase 6' . PHP_EOL . str_repeat('=', 72) . PHP_EOL;

BaseDatos::iniciarTransaccion();
try {
    $repo = new RepositorioFichas();
    // Se elige una referencia COMPLETA: con telas, curva y procesos.
    // Tomar "la ultima" hacia que la prueba dependiera de con que
    // estuviera jugando el usuario en ese momento.
    $ref = BaseDatos::fila(
        "SELECT r.id, r.marca_id, m.nombre AS marca
           FROM referencias r
           JOIN marcas m ON m.id = r.marca_id
          WHERE r.activa = 1
            AND EXISTS (SELECT 1 FROM referencia_telas t WHERE t.referencia_id = r.id)
            AND EXISTS (SELECT 1 FROM procesos pr      WHERE pr.referencia_id = r.id)
            AND (SELECT COALESCE(SUM(v.cantidad),0) FROM variantes_talla v WHERE v.referencia_id = r.id) > 0
          ORDER BY r.id DESC LIMIT 1"
    );

    if ($ref === null) {
        echo PHP_EOL . "  No hay ninguna referencia completa (telas + curva + procesos)." . PHP_EOL;
        echo "  Crea una desde la aplicacion y vuelve a correr esta prueba." . PHP_EOL;
        BaseDatos::revertir();
        exit(1);
    }
    $ctx  = ContextoReferencia::cargar((int)$ref['marca_id'], (int)$ref['id']);

    seccion('1 · Contenido del snapshot');
    $snap = GeneradorFicha::construir($ctx, (string)$ref['marca']);

    cierto('incluye medidas por talla', $snap['medidas'] !== []);
    cierto('incluye la curva de producción', $snap['curva'] !== []);
    cierto('incluye telas con ancho', isset($snap['telas'][0]['ancho_cm']));
    cierto('incluye consumo de tela del lote', ($snap['telas'][0]['consumo_m'] ?? 0) > 0,
        $snap['telas'][0]['consumo_m'] . ' m');
    cierto('incluye procesos', $snap['procesos'] !== []);

    // Lo que NO debe llevar: la ficha va al taller, no es el costeo.
    $json = json_encode($snap);
    cierto('NO lleva precios ni costos',
        !str_contains($json, 'precio') && !str_contains($json, 'costo') && !str_contains($json, 'margen'),
        'la ficha no revela la estructura de costos');

    seccion('2 · Emisión y versionado');
    $a = $repo->emitir((int)$ref['id'], $snap);
    $b = $repo->emitir((int)$ref['id'], $snap);
    cierto('la primera versión es la 1', $a['version'] === 1);
    cierto('la segunda incrementa', $b['version'] === 2);
    cierto('cada versión tiene su propio token', $a['token'] !== $b['token']);
    cierto('el token mide 43 caracteres', strlen($a['token']) === 43, strlen($a['token']) . ' caracteres');
    cierto('el token es seguro en una URL', preg_match('/^[A-Za-z0-9\-_]+$/', $a['token']) === 1);

    seccion('3 · Congelado: la ficha no cambia bajo los pies del taller');
    $antes = BaseDatos::json($repo->porToken($a['token'])['snapshot']);
    BaseDatos::consultar("UPDATE referencias SET nombre = 'CAMBIADO', merma_pct = 99 WHERE id = ?", [$ref['id']]);
    $despues = BaseDatos::json($repo->porToken($a['token'])['snapshot']);
    cierto('el snapshot sobrevive a un cambio en la referencia',
        $antes['referencia']['nombre'] === $despues['referencia']['nombre']
        && $antes['merma_pct'] === $despues['merma_pct'],
        'sigue diciendo «' . $despues['referencia']['nombre'] . '»');

    seccion('4 · Acceso por token');
    cierto('un token válido abre', $repo->porToken($a['token']) !== null);
    cierto('un token inventado no abre', $repo->porToken('noexiste') === null);
    cierto('una cadena rara no llega a la base de datos',
        $repo->porToken("' OR 1=1 --") === null);
    $repo->revocar((int)$ref['marca_id'], $a['id']);
    cierto('un enlace anulado deja de abrir', $repo->porToken($a['token']) === null);
    cierto('las demás versiones siguen abriendo', $repo->porToken($b['token']) !== null);

    seccion('5 · Cotizaciones');
    $repo->guardarCotizacion($b['id'], [
        'taller_nombre' => 'Taller de prueba', 'contacto' => '300 000 0000',
        'costo_confeccion_unitario' => 9500, 'dias_entrega' => 12, 'observaciones' => 'Sin novedad',
    ], '192.0.2.10');
    $cots = $repo->cotizacionesDe((int)$ref['marca_id'], (int)$ref['id']);
    cierto('la cotización queda asociada a la ficha', count($cots) === 1);
    cierto('guarda el costo', (float)$cots[0]['costo_confeccion_unitario'] === 9500.0);
    cierto('cuenta las cotizaciones recientes por IP',
        $repo->cotizacionesRecientesDe('192.0.2.10') === 1);
    cierto('otra IP no queda limitada', $repo->cotizacionesRecientesDe('198.51.100.7') === 0);

    seccion('6 · Generación del PDF');
    $t0  = microtime(true);
    $pdf = FichaPdf::generar($snap, 2, 'http://localhost/trazo/publico/index.php?r=ficha&t=' . $b['token']);
    $ms  = (microtime(true) - $t0) * 1000;

    cierto('produce un PDF válido', str_starts_with($pdf, '%PDF-'), substr($pdf, 0, 8));
    cierto('tiene tamaño razonable', strlen($pdf) > 2000, number_format(strlen($pdf) / 1024, 1) . ' KB');
    cierto('se genera en menos de 5 segundos', $ms < 5000, number_format($ms, 0) . ' ms');
    cierto('el nombre de archivo es legible',
        str_ends_with(FichaPdf::nombreArchivo($snap, 2), '-ficha-v2.pdf'),
        FichaPdf::nombreArchivo($snap, 2));

    $ruta = TRAZO_RAIZ . '/almacenamiento/pdf/muestra.pdf';
    file_put_contents($ruta, $pdf);
    echo PHP_EOL . '  PDF de muestra escrito en almacenamiento/pdf/muestra.pdf' . PHP_EOL;

} finally {
    BaseDatos::revertir();
}

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;
if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. Los datos de prueba se revirtieron." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL; exit(0);
}
echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL; exit(1);
