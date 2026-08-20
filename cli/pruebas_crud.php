<?php

declare(strict_types=1);

/**
 * TRAZO — Pruebas de la capa de datos de la fase 3.
 *
 *     C:\xampp\php\php.exe cli\pruebas_crud.php
 *
 * Prueba los repositorios contra la base de datos real, dentro de una
 * transacción que se deshace al final. Así se puede correr tantas veces
 * como haga falta sin dejar basura ni depender del estado previo.
 *
 * Lo que interesa comprobar aquí no es que el SQL «funcione», sino tres
 * reglas que si se rompen no dan error visible:
 *
 *   1. El aislamiento por marca: una marca no puede ver ni tocar lo de
 *      otra cambiando un id.
 *   2. La herencia catálogo/precio propio, campo por campo.
 *   3. Que la referencia guardada produzca un costeo real, con la
 *      procedencia de los precios declarada.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Motor\MotorCostos;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Motor\Proceso;
use Trazo\Nucleo\BaseDatos;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Repositorio\RepositorioInsumos;
use Trazo\Repositorio\RepositorioReferencias;
use Trazo\Repositorio\RepositorioUsuarios;

$total = 0;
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

    printf("  %-7s %-48s %s%s", $condicion ? '[ OK ]' : '[FALLA]', $titulo, $detalle, PHP_EOL);
}

function igual(string $titulo, mixed $obtenido, mixed $esperado): void
{
    $ok = is_float($esperado) || is_float($obtenido)
        ? abs((float) $obtenido - (float) $esperado) < 0.005
        : $obtenido === $esperado;

    cierto($titulo, $ok, 'esperado ' . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
}

echo str_repeat('=', 72) . PHP_EOL;
echo 'TRAZO · Pruebas de autenticación, insumos y referencias · Fase 3' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;

// Toda la prueba corre dentro de una transacción que se revierte al
// final. Se usa el contador de BaseDatos y no PDO directamente, porque
// los repositorios abren sus propias transacciones anidadas.
BaseDatos::iniciarTransaccion();

try {
    $usuarios    = new RepositorioUsuarios();
    $insumos     = new RepositorioInsumos();
    $catalogo    = new RepositorioCatalogo();
    $referencias = new RepositorioReferencias();

    $sufijo = bin2hex(random_bytes(4));

    // -----------------------------------------------------------------
    seccion('1 · Registro de dos marcas distintas');
    // -----------------------------------------------------------------

    [$usuarioA, $marcaA] = $usuarios->registrar(
        'Ana', "ana.{$sufijo}@prueba.local", 'contrasena123', "Marca A {$sufijo}"
    );
    [$usuarioB, $marcaB] = $usuarios->registrar(
        'Beto', "beto.{$sufijo}@prueba.local", 'contrasena123', "Marca B {$sufijo}"
    );

    cierto('se crean usuario y marca juntos', $usuarioA > 0 && $marcaA > 0, "usuario {$usuarioA} / marca {$marcaA}");
    cierto('son marcas distintas', $marcaA !== $marcaB);

    cierto(
        'la contraseña se guarda hasheada, no en texto',
        !str_contains(
            (string) BaseDatos::valor('SELECT password_hash FROM usuarios WHERE id = ?', [$usuarioA]),
            'contrasena123'
        )
    );

    cierto('acepta las credenciales correctas',
        $usuarios->verificar("ana.{$sufijo}@prueba.local", 'contrasena123') !== null);
    cierto('rechaza una contraseña equivocada',
        $usuarios->verificar("ana.{$sufijo}@prueba.local", 'otra') === null);
    cierto('rechaza un correo inexistente',
        $usuarios->verificar("nadie.{$sufijo}@prueba.local", 'contrasena123') === null);

    // -----------------------------------------------------------------
    seccion('2 · Herencia del catálogo y precio propio');
    // -----------------------------------------------------------------

    // Insumo 1 del catálogo semilla: jersey de 150 cm a $34.000 el kilo.
    $telaCatalogo = $insumos->buscar($marcaA, 1);

    cierto('la marca ve el catálogo compartido', $telaCatalogo !== null, $telaCatalogo?->nombre() ?? '');
    cierto('sin ajuste, el precio es estimado', $telaCatalogo->precioEsEstimado());
    igual('precio heredado del catálogo', $telaCatalogo->precio(), 34000.0);
    igual('ancho heredado del catálogo', $telaCatalogo->anchoTelaCm(), 150.0);

    // La marca A corrige SOLO el precio. El ancho y el gramaje se siguen
    // heredando: es el punto del modelo de sobrescritura por campo.
    $insumos->guardarAjuste($marcaA, 1, ['precio' => '29500', 'proveedor_propio' => 'Mi proveedor']);

    $telaA = $insumos->buscar($marcaA, 1);
    igual('la marca A ve su propio precio', $telaA->precio(), 29500.0);
    cierto('el precio deja de ser estimado', !$telaA->precioEsEstimado());
    igual('el ancho se sigue heredando', $telaA->anchoTelaCm(), 150.0);
    cierto('el ancho sigue marcado como estimado', $telaA->esEstimado('ancho_tela_cm'));
    igual('el gramaje se sigue heredando', $telaA->gramajeGM2(), 160.0);
    igual('guarda el proveedor propio', $telaA->proveedor(), 'Mi proveedor');

    // Y lo más importante: no contamina a nadie más.
    $telaB = $insumos->buscar($marcaB, 1);
    igual('la marca B sigue viendo el precio del catálogo', $telaB->precio(), 34000.0);
    cierto('para la marca B sigue siendo estimado', $telaB->precioEsEstimado());

    igual('el catálogo compartido no se modificó',
        (float) BaseDatos::valor('SELECT precio FROM insumos WHERE id = 1'), 34000.0);

    // Deshacer devuelve la herencia.
    $insumos->borrarAjuste($marcaA, 1);
    cierto('descartar el ajuste devuelve la herencia', $insumos->buscar($marcaA, 1)->precioEsEstimado());
    $insumos->guardarAjuste($marcaA, 1, ['precio' => '29500']);

    // -----------------------------------------------------------------
    seccion('3 · Insumo propio de una marca');
    // -----------------------------------------------------------------

    $propioId = $insumos->crearPropio($marcaA, [
        'proveedor_id' => 1, 'nombre' => "Tela exclusiva {$sufijo}", 'categoria' => 'tela',
        'tipo_cobro' => 'por_metro', 'precio' => '18000', 'unidad_venta' => 'metro',
        'minimo_compra' => '', 'costo_montaje' => '', 'ancho_tela_cm' => '160',
        'tipo_ancho' => 'abierta', 'gramaje_g_m2' => '', 'composicion' => '100% lino',
    ]);

    $propio = $insumos->buscar($marcaA, $propioId);
    cierto('la marca A ve su insumo propio', $propio !== null);
    cierto('un insumo propio nunca es estimado', !$propio->precioEsEstimado());
    cierto('se marca como de la marca', $propio->esDeLaMarca());
    cierto('la marca B NO ve el insumo de la marca A', $insumos->buscar($marcaB, $propioId) === null);

    $resumen = $insumos->resumenProcedencia($marcaA);
    cierto('el resumen cuenta precios propios y estimados',
        $resumen['propios'] === 2 && $resumen['estimados'] === 10,
        "{$resumen['propios']} propios / {$resumen['estimados']} estimados");

    // -----------------------------------------------------------------
    seccion('4 · CRUD de referencias y aislamiento por marca');
    // -----------------------------------------------------------------

    // El hoodie es el tipo con dos telas: es el que ejercita el modelo.
    $hoodieId = (int) BaseDatos::valor("SELECT id FROM tipos_prenda WHERE slug = 'hoodie'");

    $refId = $referencias->crear($marcaA, 'Hoodie de prueba', $hoodieId, 'PRB-001');
    cierto('crea la referencia con lo mínimo', $refId > 0);

    $creada = $referencias->buscar($marcaA, $refId);
    cierto('copia las medidas del catálogo', $creada !== null && $creada['medidas'] !== '');
    igual('hereda la talla base del tipo de prenda', $creada['talla_base'], 'M');

    $variantes = $referencias->variantes($refId);
    igual('crea una variante por cada talla del escalado', count($variantes), 4);
    igual('la curva arranca en cero', array_sum($referencias->curva($refId)), 0);

    // Aislamiento: el mismo id, desde la otra marca.
    cierto('la marca B no puede leer la referencia de A',
        $referencias->buscar($marcaB, $refId) === null);

    $antes = count($referencias->listar($marcaB));
    $referencias->eliminar($marcaB, $refId);
    cierto('la marca B no puede eliminar la referencia de A',
        $referencias->buscar($marcaA, $refId) !== null);
    igual('y su propia lista no cambia', count($referencias->listar($marcaB)), $antes);

    // -----------------------------------------------------------------
    seccion('5 · Guardado completo de la referencia');
    // -----------------------------------------------------------------

    $roles = $catalogo->rolesDeTela($hoodieId);
    igual('el hoodie declara dos roles de tela', $roles, ['principal', 'rib']);

    $referencias->guardar($marcaA, $refId, [
        'nombre' => 'Hoodie invierno', 'codigo' => 'PRB-002', 'talla_base' => 'M',
        'medidas' => ['ancho_pecho' => 61, 'largo_total' => 71, 'medida_inventada' => 999],
        'merma_pct' => 12, 'margen_objetivo_pct' => 55, 'eficiencia_corte' => 0.85,
        'telas'   => ['principal' => 3, 'rib' => 4],       // felpa 180 cm y rib 90 cm
        'insumos' => [5 => 2.0, 8 => 1.0],                  // 2 marquillas y 1 bolsa
        'procesos' => [
            ['nombre' => 'Confección', 'especificacion' => 'Filete 4 hilos', 'costo_unitario' => 9000],
            ['nombre' => '',           'especificacion' => '',               'costo_unitario' => 0],
        ],
        'curva' => ['S' => 10, 'M' => 20, 'L' => 15, 'XL' => 5],
    ]);

    $guardada = $referencias->buscar($marcaA, $refId);
    igual('guarda el nombre', $guardada['nombre'], 'Hoodie invierno');
    igual('guarda la merma', (float) $guardada['merma_pct'], 12.0);

    $medidas = BaseDatos::json($guardada['medidas']);
    igual('acepta la medida modificada', (float) $medidas['ancho_pecho'], 61.0);
    cierto('descarta una medida que el tipo no declara',
        !array_key_exists('medida_inventada', $medidas));
    cierto('rellena las medidas que no vinieron en el formulario',
        array_key_exists('ancho_capucha', $medidas), 'ancho_capucha = ' . $medidas['ancho_capucha']);

    igual('guarda las dos telas por rol', $referencias->telas($refId), ['principal' => 3, 'rib' => 4]);
    igual('guarda los insumos con su cantidad', $referencias->insumos($refId), [5 => 2.0, 8 => 1.0]);
    igual('descarta las filas de proceso vacías', count($referencias->procesos($refId)), 1);
    igual('guarda la curva de tallas', array_sum($referencias->curva($refId)), 50);

    // El escalado tiene que haberse recalculado con las medidas nuevas.
    $porTalla = [];
    foreach ($referencias->variantes($refId) as $variante) {
        $porTalla[$variante['talla']] = BaseDatos::json($variante['medidas_escaladas']);
    }
    igual('M conserva la medida base',          (float) $porTalla['M']['ancho_pecho'], 61.0);
    igual('L aplica el incremento (+3)',        (float) $porTalla['L']['ancho_pecho'], 64.0);
    igual('S aplica el decremento (−3)',        (float) $porTalla['S']['ancho_pecho'], 58.0);
    igual('el largo escala distinto que el pecho (+2,5)',
        (float) $porTalla['L']['largo_total'], 73.5);

    // Guardar dos veces no debe duplicar nada.
    $referencias->guardar($marcaA, $refId, [
        'nombre' => 'Hoodie invierno', 'codigo' => 'PRB-002', 'talla_base' => 'M',
        'medidas' => $medidas, 'merma_pct' => 12, 'margen_objetivo_pct' => 55,
        'eficiencia_corte' => 0.85, 'telas' => ['principal' => 3, 'rib' => 4],
        'insumos' => [5 => 2.0, 8 => 1.0],
        'procesos' => [['nombre' => 'Confección', 'especificacion' => '', 'costo_unitario' => 9000]],
        'curva' => ['S' => 10, 'M' => 20, 'L' => 15, 'XL' => 5],
    ]);

    igual('guardar de nuevo no duplica variantes', count($referencias->variantes($refId)), 4);
    igual('guardar de nuevo no duplica insumos', count($referencias->insumos($refId)), 2);
    igual('guardar de nuevo no duplica procesos', count($referencias->procesos($refId)), 1);

    // -----------------------------------------------------------------
    seccion('6 · La referencia guardada produce un costeo real');
    // -----------------------------------------------------------------

    // Es la prueba de que la fase 3 se conecta con las fases 1 y 2: se
    // arma el costeo desde lo que quedó en la base de datos.

    $telasRef   = $referencias->telas($refId);
    $insumosRef = $referencias->insumos($refId);

    // La marca confirma el precio de la felpa que de verdad usa (insumo 3).
    // El rib, la marquilla y la bolsa se quedan con el precio del catálogo:
    // así el costeo tiene las dos procedencias mezcladas, que es el caso
    // real de una marca a medio cargar.
    $insumos->guardarAjuste($marcaA, 3, ['precio' => '41000']);

    $resueltos  = $insumos->porIds($marcaA, array_merge(array_values($telasRef), array_keys($insumosRef)));

    $insumosCosteables = [];
    $parametrosPorRol  = [];

    foreach ($telasRef as $rol => $insumoId) {
        $tela = $resueltos[$insumoId];
        $insumosCosteables[] = $tela->aInsumoCosteable(rolTela: $rol);
        $parametrosPorRol[$rol] = new ParametrosTrazo(
            anchoTelaCm: (float) $tela->anchoTelaCm(),
            eficienciaCorte: (float) $guardada['eficiencia_corte'],
            mermaPct: (float) $guardada['merma_pct'],
        );
    }

    foreach ($insumosRef as $insumoId => $cantidad) {
        $insumosCosteables[] = $resueltos[$insumoId]->aInsumoCosteable($cantidad);
    }

    $procesosCosteables = array_map(
        static fn (array $p): Proceso => new Proceso(
            $p['nombre'], (float) $p['costo_unitario'], $p['especificacion']
        ),
        $referencias->procesos($refId)
    );

    $medidasPorTalla = [];
    foreach ($referencias->variantes($refId) as $variante) {
        $medidasPorTalla[$variante['talla']] = array_map(
            'floatval',
            BaseDatos::json($variante['medidas_escaladas'])
        );
    }

    $motor = new MotorCostos(
        $insumosCosteables,
        $procesosCosteables,
        (float) $guardada['margen_objetivo_pct']
    );

    $costeo = $motor->calcular(
        $catalogo->piezas($hoodieId),
        $medidasPorTalla,
        $referencias->curva($refId),
        $parametrosPorRol
    );

    igual('costea las 50 unidades del lote', $costeo->unidadesTotales, 50);
    cierto('la suma por talla cuadra con la inversión', $costeo->cuadra());
    cierto('la XL cuesta más que la S por tela',
        $costeo->talla('XL')->costoTelaUnitario > $costeo->talla('S')->costoTelaUnitario,
        sprintf('S %s vs XL %s',
            number_format($costeo->talla('S')->costoTelaUnitario, 0, ',', '.'),
            number_format($costeo->talla('XL')->costoTelaUnitario, 0, ',', '.')));
    cierto('traza las dos telas por separado',
        isset($costeo->metrosPorRol['principal'], $costeo->metrosPorRol['rib']));
    cierto('convierte a kilos las telas que se venden así',
        isset($costeo->kilosPorRol['principal']));

    printf(
        '%s    Costo promedio %s · precio sugerido %s · inversión %s%s',
        PHP_EOL,
        '$' . number_format($costeo->costoPromedioPonderado, 0, ',', '.'),
        '$' . number_format($costeo->precioSugeridoPromedio, 0, ',', '.'),
        '$' . number_format($costeo->inversionTotal, 0, ',', '.'),
        PHP_EOL
    );

    // Y aquí está la razón de todo el modelo de precios propios.
    cierto('el costeo declara que se apoya en precios estimados',
        $costeo->tienePreciosEstimados());
    printf(
        '    %s %% del costo viene de precios del catálogo, no confirmados por la marca.%s',
        number_format($costeo->proporcionEstimada() * 100, 1, ',', '.'),
        PHP_EOL
    );

    foreach ($costeo->insumosConPrecioEstimado() as $estimado) {
        printf('      · %s%s', $estimado->nombre, PHP_EOL);
    }

    // El precio propio tiene que llegar hasta el resultado del costeo:
    // es la cadena completa marca_insumos -> InsumoResuelto ->
    // InsumoCosteable -> CostoInsumo -> ResultadoCosto.
    $nombresEstimados = array_map(
        static fn ($i): string => $i->nombre,
        $costeo->insumosConPrecioEstimado()
    );

    cierto('la felpa con precio propio NO figura como estimada',
        !in_array('Felpa francesa · 180 cm', $nombresEstimados, true));
    cierto('el rib sin precio propio SÍ figura como estimado',
        in_array('Rib 1x1 puño y pretina · 90 cm', $nombresEstimados, true));

    igual('la felpa se costea con el precio de la marca',
        $resueltos[$telasRef['principal']]->precio(), 41000.0);
    cierto('confirmar un precio baja la proporción estimada',
        $costeo->proporcionEstimada() < 0.50,
        number_format($costeo->proporcionEstimada() * 100, 1, ',', '.') . ' % estimado');

} finally {
    // Nada de lo que hizo esta prueba queda en la base de datos.
    BaseDatos::revertir();
}

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. Los datos de prueba se revirtieron." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
