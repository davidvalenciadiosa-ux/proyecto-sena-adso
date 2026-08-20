<?php

declare(strict_types=1);

/**
 * TRAZO — Verificación de la instalación (fase 0).
 *
 * Comprueba que el entorno está listo antes de empezar a construir los
 * motores. Se ejecuta desde la raíz del proyecto:
 *
 *     C:\xampp\php\php.exe cli\verificar_instalacion.php
 *
 * Devuelve código de salida 0 si todo está bien y 1 si algo falla, para
 * poder encadenarlo con otros scripts más adelante.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Nucleo\BaseDatos;

/** Contador global de fallos. */
$fallos = 0;

/** Imprime el resultado de una comprobación. */
function comprobar(string $titulo, bool $ok, string $detalle = ''): void
{
    global $fallos;

    if (!$ok) {
        $fallos++;
    }

    $marca = $ok ? '[ OK ]' : '[FALLA]';
    printf("%-7s %-42s %s%s", $marca, $titulo, $detalle, PHP_EOL);
}

function titulo(string $texto): void
{
    echo PHP_EOL . $texto . PHP_EOL . str_repeat('-', 72) . PHP_EOL;
}

echo str_repeat('=', 72) . PHP_EOL;
echo 'TRAZO · Verificación de instalación · Fase 0' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;


// ---------------------------------------------------------------------
titulo('1 · Entorno PHP');
// ---------------------------------------------------------------------

comprobar('PHP 8.1 o superior', PHP_VERSION_ID >= 80100, 'versión ' . PHP_VERSION);
comprobar('Extensión pdo_mysql', extension_loaded('pdo_mysql'));
comprobar('Extensión json',      extension_loaded('json'));
comprobar('Extensión mbstring',  extension_loaded('mbstring'));

$dompdf = is_dir(TRAZO_RAIZ . '/vendor/dompdf');
comprobar(
    'Dompdf instalado',
    true, // no es un fallo todavía: se necesita a partir de la fase 6
    $dompdf ? 'sí' : 'aún no (se instala con Composer en la fase 6)'
);


// ---------------------------------------------------------------------
titulo('2 · Conexión a la base de datos');
// ---------------------------------------------------------------------

try {
    $pdo = BaseDatos::conexion();
    $motor = (string) BaseDatos::valor('SELECT VERSION()');
    comprobar('Conexión establecida', true, $motor);

    $esMariaDB = stripos($motor, 'mariadb') !== false;
    comprobar(
        'Compatibilidad del motor',
        true,
        $esMariaDB
            ? 'MariaDB: los JSON se procesan en PHP, no con funciones SQL'
            : 'MySQL: compatible'
    );
} catch (Throwable $e) {
    comprobar('Conexión establecida', false, $e->getMessage());
    echo PHP_EOL . 'No se puede continuar sin base de datos.' . PHP_EOL;
    exit(1);
}


// ---------------------------------------------------------------------
titulo('3 · Esquema');
// ---------------------------------------------------------------------

$tablasEsperadas = [
    'usuarios', 'marcas', 'proveedores', 'talleres',
    'insumos', 'tipos_prenda', 'tipo_prenda_escalado', 'referencias',
    'referencia_telas', 'referencia_insumos', 'procesos', 'variantes_talla',
    'variante_consumos', 'fichas', 'cotizaciones', 'producciones',
    'produccion_consumos', 'calibraciones',
];

// SHOW TABLES devuelve una sola columna cuyo nombre varía según el
// motor, así que se lee por posición en vez de por nombre.
$existentes = array_map(
    'strval',
    BaseDatos::conexion()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)
);

foreach ($tablasEsperadas as $tabla) {
    comprobar('Tabla ' . $tabla, in_array($tabla, $existentes, true));
}


// ---------------------------------------------------------------------
titulo('4 · Datos semilla');
// ---------------------------------------------------------------------

$conteos = [
    'proveedores'          => 4,
    'talleres'             => 2,
    'insumos'              => 11,
    'tipos_prenda'         => 3,
    'tipo_prenda_escalado' => 12,
];

foreach ($conteos as $tabla => $esperado) {
    $real = (int) BaseDatos::valor("SELECT COUNT(*) FROM {$tabla}");
    comprobar(
        "Filas en {$tabla}",
        $real === $esperado,
        "{$real} de {$esperado} esperadas"
    );
}


// ---------------------------------------------------------------------
titulo('5 · Integridad de los JSON del catálogo');
// ---------------------------------------------------------------------

$tipos = BaseDatos::filas('SELECT id, slug, nombre, medidas_base, piezas FROM tipos_prenda ORDER BY id');

foreach ($tipos as $tipo) {
    $medidas = BaseDatos::json($tipo['medidas_base']);
    $piezas  = BaseDatos::json($tipo['piezas'])['piezas'] ?? [];

    $ok = $medidas !== [] && $piezas !== [];
    $rolesTela = array_unique(array_column($piezas, 'tela'));

    comprobar(
        'Tipo de prenda: ' . $tipo['slug'],
        $ok,
        count($piezas) . ' piezas · ' . count($medidas) . ' medidas · telas: '
        . implode(', ', $rolesTela)
    );

    // Toda medida referida por una pieza debe existir en medidas_base.
    foreach ($piezas as $pieza) {
        foreach (['ancho', 'alto'] as $eje) {
            $nombreMedida = $pieza[$eje]['medida'] ?? null;
            if ($nombreMedida !== null && !array_key_exists($nombreMedida, $medidas)) {
                comprobar(
                    "  · {$pieza['clave']}.{$eje}",
                    false,
                    "la medida «{$nombreMedida}» no existe en medidas_base"
                );
            }
        }
    }
}


// ---------------------------------------------------------------------
titulo('6 · Integridad del escalado');
// ---------------------------------------------------------------------

foreach ($tipos as $tipo) {
    $medidas = BaseDatos::json($tipo['medidas_base']);
    $tallas  = BaseDatos::filas(
        'SELECT talla, orden, es_base, deltas FROM tipo_prenda_escalado
          WHERE tipo_prenda_id = ? ORDER BY orden',
        [$tipo['id']]
    );

    $bases = array_filter($tallas, static fn (array $t): bool => (int) $t['es_base'] === 1);

    comprobar(
        'Escalado ' . $tipo['slug'],
        count($tallas) > 0 && count($bases) === 1,
        count($tallas) . ' tallas · talla base: '
        . ($bases ? reset($bases)['talla'] : 'NINGUNA')
    );

    // Cada talla debe declarar delta para todas las medidas del tipo.
    foreach ($tallas as $t) {
        $deltas = BaseDatos::json($t['deltas']);
        $faltan = array_diff(array_keys($medidas), array_keys($deltas));

        if ($faltan !== []) {
            comprobar(
                "  · talla {$t['talla']}",
                false,
                'sin delta para: ' . implode(', ', $faltan)
            );
        }
    }
}


// ---------------------------------------------------------------------
titulo('7 · Coherencia de los insumos');
// ---------------------------------------------------------------------

$insumos = BaseDatos::filas(
    'SELECT nombre, categoria, tipo_cobro, unidad_venta, precio,
            ancho_tela_cm, gramaje_g_m2, minimo_compra, costo_montaje
       FROM insumos ORDER BY id'
);

foreach ($insumos as $insumo) {
    $errores = [];

    // Toda tela necesita ancho de rollo: sin él no hay trazo posible.
    if ($insumo['categoria'] === 'tela' && $insumo['ancho_tela_cm'] === null) {
        $errores[] = 'tela sin ancho_tela_cm';
    }

    // Si se vende por kilo hace falta el gramaje para convertir metros a kilos.
    if ($insumo['unidad_venta'] === 'kilo' && $insumo['gramaje_g_m2'] === null) {
        $errores[] = 'venta por kilo sin gramaje_g_m2';
    }

    if ($insumo['tipo_cobro'] === 'por_unidad_con_minimo' && $insumo['minimo_compra'] === null) {
        $errores[] = 'cobro con mínimo sin minimo_compra';
    }

    if ($insumo['tipo_cobro'] === 'montaje_mas_unidad' && $insumo['costo_montaje'] === null) {
        $errores[] = 'cobro con montaje sin costo_montaje';
    }

    comprobar(
        'Insumo: ' . mb_substr($insumo['nombre'], 0, 34),
        $errores === [],
        $errores === [] ? $insumo['tipo_cobro'] . ' · ' . $insumo['unidad_venta']
                        : implode('; ', $errores)
    );
}

// Los cinco tipos de cobro deben estar representados en las semillas,
// para que las pruebas de la fase 2 cubran todas las fórmulas.
$cobros = array_unique(array_column($insumos, 'tipo_cobro'));
$esperados = ['por_metro', 'por_unidad', 'por_unidad_con_minimo', 'montaje_mas_unidad', 'por_lote'];
comprobar(
    'Los 5 tipos de cobro con ejemplo',
    array_diff($esperados, $cobros) === [],
    implode(', ', $cobros)
);

// Debe existir al menos una tela angosta: sin ella el aviso de umbral de
// ancho de tela no se puede demostrar con el catálogo semilla.
$anchos = array_filter(array_column($insumos, 'ancho_tela_cm'));
comprobar(
    'Tela angosta para demostrar el umbral',
    $anchos !== [] && min(array_map('floatval', $anchos)) <= 120.0,
    'ancho mínimo del catálogo: ' . ($anchos ? min(array_map('floatval', $anchos)) . ' cm' : 'n/d')
);


// ---------------------------------------------------------------------
echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo 'Todo correcto. El entorno está listo para la fase 1.' . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "Se encontraron {$fallos} problema(s). Revisa los puntos marcados como FALLA." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
