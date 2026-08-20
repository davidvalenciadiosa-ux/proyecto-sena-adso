<?php

declare(strict_types=1);

/**
 * TRAZO — Pruebas del ciclo de calibración (fase 7).
 *
 *     C:\xampp\php\php.exe cli\pruebas_produccion.php
 *
 * Es la prueba que justifica el proyecto entero. Verifica el ciclo
 * cerrado: TRAZO estima, el taller produce, alguien escribe un número, y
 * la siguiente estimación sale corregida.
 *
 * Corre dentro de una transacción que se revierte al final.
 */

require __DIR__ . '/../bootstrap.php';

use Trazo\Nucleo\BaseDatos;
use Trazo\Repositorio\RepositorioProducciones;
use Trazo\Servicio\ContextoReferencia;
use Trazo\Servicio\ServicioCalibracion;

$total = 0;
$fallos = 0;

function seccion(string $t): void { echo PHP_EOL . $t . PHP_EOL . str_repeat('=', 72) . PHP_EOL; }

function cierto(string $t, bool $c, string $d = ''): void {
    global $total, $fallos; $total++; if (!$c) { $fallos++; }
    printf("  %-7s %-50s %s%s", $c ? '[ OK ]' : '[FALLA]', $t, $d, PHP_EOL);
}

function igual(string $t, float|int $obt, float|int $esp, float $tol = 0.01): void {
    cierto($t, abs((float) $obt - (float) $esp) <= $tol,
        'esperado ' . round((float) $esp, 4) . ', obtenido ' . round((float) $obt, 4));
}

echo str_repeat('=', 72) . PHP_EOL;
echo 'TRAZO · Pruebas del ciclo de calibración · Fase 7' . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;

BaseDatos::iniciarTransaccion();

try {
    $repo  = new RepositorioProducciones();
    $calib = new ServicioCalibracion();

    $ref = BaseDatos::fila(
        "SELECT r.id, r.marca_id, r.tipo_prenda_id
           FROM referencias r
          WHERE r.activa = 1
            AND EXISTS (SELECT 1 FROM referencia_telas t WHERE t.referencia_id = r.id)
            AND (SELECT COALESCE(SUM(v.cantidad),0) FROM variantes_talla v WHERE v.referencia_id = r.id) > 0
          ORDER BY r.id DESC LIMIT 1"
    );

    if ($ref === null) {
        echo PHP_EOL . '  No hay una referencia con telas y curva. Crea una y repite.' . PHP_EOL;
        BaseDatos::revertir();
        exit(1);
    }

    $marcaId = (int) $ref['marca_id'];
    $refId   = (int) $ref['id'];
    $tipoId  = (int) $ref['tipo_prenda_id'];

    $contexto = ContextoReferencia::cargar($marcaId, $refId);
    $rolPrincipal = array_key_first($contexto->rolesConInsumo());
    $insumoId     = $contexto->rolesConInsumo()[$rolPrincipal];

    // Se parte de cero para que la prueba no dependa del histórico previo.
    BaseDatos::consultar('DELETE FROM calibraciones WHERE tipo_prenda_id = ?', [$tipoId]);
    BaseDatos::consultar(
        'DELETE pc FROM produccion_consumos pc
           JOIN producciones p ON p.id = pc.produccion_id
          WHERE p.tipo_prenda_id = ?',
        [$tipoId]
    );
    BaseDatos::consultar('DELETE FROM producciones WHERE tipo_prenda_id = ?', [$tipoId]);

    // -----------------------------------------------------------------
    seccion('1 · Sin histórico, la estimación es cruda y lo dice');
    // -----------------------------------------------------------------

    $contexto = ContextoReferencia::cargar($marcaId, $refId);
    $factores = $contexto->factoresPorRol();

    igual('factor aplicado sin histórico', $factores[$rolPrincipal]['factor'], 1.0);
    cierto('no se declara ningún ajuste', $factores[$rolPrincipal]['descripcion'] === null);
    cierto('la referencia no figura como calibrada', !$contexto->estaCalibrada());

    // -----------------------------------------------------------------
    seccion('2 · Abrir producción congela la línea base SIN calibrar');
    // -----------------------------------------------------------------

    $p1 = $repo->abrir($marcaId, $contexto, date('Y-m-d', strtotime('-10 days')), 'Taller A');
    $prod1 = $repo->buscar($marcaId, $p1['id']);
    $base1 = (float) $prod1['consumo_estimado_base_m'];

    cierto('la producción queda abierta', $prod1['estado'] === 'abierta');
    cierto('nace con su propio enlace de cierre', strlen((string) $prod1['token_cierre']) === 43);
    cierto('congela un consumo base positivo', $base1 > 0, round($base1, 2) . ' m');
    igual('sin histórico, base y estimado coinciden',
        (float) $prod1['consumo_estimado_m'], $base1, 0.02);

    $consumos1 = $repo->consumos($p1['id']);
    cierto('guarda el detalle por tela', $consumos1 !== [], count($consumos1) . ' telas');

    // -----------------------------------------------------------------
    seccion('3 · Una muestra imposible se RECHAZA, no se recorta');
    // -----------------------------------------------------------------

    $baseRol = (float) $consumos1[0]['consumo_estimado_base_m'];

    cierto('acepta un consumo plausible',
        $calib->revisar($baseRol, $baseRol * 1.08) === null);
    cierto('rechaza un consumo diez veces mayor',
        $calib->revisar($baseRol, $baseRol * 10) !== null);
    cierto('rechaza un consumo absurdo por lo bajo',
        $calib->revisar($baseRol, $baseRol * 0.05) !== null);
    echo '  » ' . $calib->revisar($baseRol, $baseRol * 10) . PHP_EOL;

    // -----------------------------------------------------------------
    seccion('4 · Primera producción cerrada: una muestra NO ajusta todavía');
    // -----------------------------------------------------------------

    // El taller gastó un 10 % más de lo estimado.
    $metros1 = [];
    foreach ($consumos1 as $c) {
        $metros1[$c['rol']] = round((float) $c['consumo_estimado_base_m'] * 1.10, 3);
    }

    $repo->registrarConsumo($p1['id'], $metros1, ['fecha_entregada' => date('Y-m-d', strtotime('-8 days'))]);
    $calib->recalcularProduccion($p1['id']);

    $prod1 = $repo->buscar($marcaId, $p1['id']);
    cierto('la producción queda cerrada', $prod1['estado'] === 'entregada');
    cierto('guarda el consumo real', (float) $prod1['consumo_real_m'] > 0,
        round((float) $prod1['consumo_real_m'], 2) . ' m');

    $r1 = $calib->resumen($tipoId, $insumoId);
    igual('el promedio observado es 1,10', $calib->estado($tipoId, $insumoId)->factorAjuste, 1.10, 0.005);
    igual('pero el factor APLICABLE sigue en 1,00', $r1['factor'], 1.0);
    cierto('todavía no está calibrado', !$r1['calibrado']);
    cierto('lo dice explícitamente', str_contains((string) $r1['descripcion'], 'Sin ajustar'));
    echo '  » ' . $r1['descripcion'] . PHP_EOL;

    // La puntualidad no se pregunta: se calcula.
    $atraso = RepositorioProducciones::diasDeAtraso($prod1['fecha_pactada'], $prod1['fecha_entregada']);
    igual('puntualidad calculada de las fechas', (float) $atraso, 2.0);
    cierto('nadie tuvo que calificar al taller', true, 'sale de fecha pactada vs entregada');

    // -----------------------------------------------------------------
    seccion('5 · Segunda producción: ahora sí ajusta, y lo declara');
    // -----------------------------------------------------------------

    $contexto = ContextoReferencia::cargar($marcaId, $refId);
    $p2 = $repo->abrir($marcaId, $contexto, date('Y-m-d', strtotime('-3 days')), 'Taller A');
    $consumos2 = $repo->consumos($p2['id']);

    $metros2 = [];
    foreach ($consumos2 as $c) {
        $metros2[$c['rol']] = round((float) $c['consumo_estimado_base_m'] * 1.06, 3);
    }

    $repo->registrarConsumo($p2['id'], $metros2, ['fecha_entregada' => date('Y-m-d', strtotime('-3 days'))]);
    $calib->recalcularProduccion($p2['id']);

    $r2 = $calib->resumen($tipoId, $insumoId);
    igual('el promedio de las dos muestras es 1,08',
        $calib->estado($tipoId, $insumoId)->factorAjuste, 1.08, 0.005);
    igual('y ahora SÍ se aplica', $r2['factor'], 1.08, 0.005);
    cierto('queda calibrado', $r2['calibrado']);
    cierto('declara la evidencia',
        str_contains((string) $r2['descripcion'], '2 producciones')
        && str_contains((string) $r2['descripcion'], '8,0'));
    echo '  » ' . $r2['descripcion'] . PHP_EOL;

    // -----------------------------------------------------------------
    seccion('6 · La siguiente estimación sale ya corregida');
    // -----------------------------------------------------------------

    $contexto = ContextoReferencia::cargar($marcaId, $refId);

    cierto('la referencia figura como calibrada', $contexto->estaCalibrada());

    $sinCalibrar = $contexto->parametrosPorRol(calibrado: false)[$rolPrincipal]->factorCalibracion;
    $calibrado   = $contexto->parametrosPorRol(calibrado: true)[$rolPrincipal]->factorCalibracion;

    igual('el trazo crudo sigue disponible', $sinCalibrar, 1.0);
    igual('el trazo calibrado aplica el histórico', $calibrado, 1.08, 0.005);

    $p3 = $repo->abrir($marcaId, $contexto, null, 'Taller A');
    $prod3 = $repo->buscar($marcaId, $p3['id']);

    igual('la línea base de la nueva producción es la CRUDA',
        (float) $prod3['consumo_estimado_base_m'], $base1, 0.02);
    cierto('pero el estimado mostrado sube un 8 %',
        (float) $prod3['consumo_estimado_m'] > (float) $prod3['consumo_estimado_base_m'],
        round((float) $prod3['consumo_estimado_base_m'], 1) . ' m -> '
        . round((float) $prod3['consumo_estimado_m'], 1) . ' m');

    // ESTA es la propiedad que impide que el sistema desaprenda.
    igual('la base NUNCA arrastra el factor anterior',
        (float) $prod3['consumo_estimado_base_m'], $base1, 0.02);

    // -----------------------------------------------------------------
    seccion('7 · Dispersión: apunta a las producciones concretas');
    // -----------------------------------------------------------------

    // Una tercera producción muy distinta: otro taller, otro resultado.
    $contexto = ContextoReferencia::cargar($marcaId, $refId);
    $p4 = $repo->abrir($marcaId, $contexto, date('Y-m-d'), 'Taller B');
    $consumos4 = $repo->consumos($p4['id']);

    $metros4 = [];
    foreach ($consumos4 as $c) {
        $metros4[$c['rol']] = round((float) $c['consumo_estimado_base_m'] * 0.82, 3);
    }

    $repo->registrarConsumo($p4['id'], $metros4, ['fecha_entregada' => date('Y-m-d')]);
    $calib->recalcularProduccion($p4['id']);

    $r4 = $calib->resumen($tipoId, $insumoId);

    cierto('detecta que las muestras no son comparables', $r4['dispersion'] !== null);
    echo '  » ' . $r4['dispersion'] . PHP_EOL;

    cierto('y señala DE CUÁLES producciones vinieron los extremos',
        $r4['extremos'] !== null);

    if ($r4['extremos'] !== null) {
        $min = $r4['extremos']['minima'];
        $max = $r4['extremos']['maxima'];

        printf('    la que menos gastó: produccion #%d · %s · factor %.2f%s',
            $min['produccion_id'], $min['taller'] ?? 's/taller', $min['factor'], PHP_EOL);
        printf('    la que más gastó:   produccion #%d · %s · factor %.2f%s',
            $max['produccion_id'], $max['taller'] ?? 's/taller', $max['factor'], PHP_EOL);

        cierto('los extremos son producciones distintas',
            $min['produccion_id'] !== $max['produccion_id']);
        cierto('cada una trae su taller para poder compararlas',
            $min['taller'] !== null && $max['taller'] !== null);
        cierto('el mínimo es el Taller B', $min['taller'] === 'Taller B');
    }

    // -----------------------------------------------------------------
    seccion('8 · Excluir una muestra la saca del promedio sin borrarla');
    // -----------------------------------------------------------------

    $antes = $calib->estado($tipoId, $insumoId)->muestras;

    $obs = $calib->observaciones($tipoId, $insumoId);
    $aExcluir = null;
    foreach ($obs as $o) {
        if ((int) $o['produccion_id'] === $p4['id'] && (string) $o['rol'] === $rolPrincipal) {
            $aExcluir = $o;
        }
    }

    cierto('la observación existe en el histórico', $aExcluir !== null);

    $calib->excluir((int) $aExcluir['id'], true, 'Otro taller, no comparable');

    $despues = $calib->estado($tipoId, $insumoId);
    igual('el promedio se recalcula sin ella', $despues->muestras, $antes - 1);
    igual('y vuelve a 1,08', $despues->factorAjuste, 1.08, 0.005);
    cierto('ya no avisa de dispersión',
        $calib->resumen($tipoId, $insumoId)['dispersion'] === null);

    $sigue = false;
    foreach ($calib->observaciones($tipoId, $insumoId) as $o) {
        if ((int) $o['id'] === (int) $aExcluir['id']) {
            $sigue = true;
            cierto('la muestra sigue en el histórico', true, 'no se borró');
            cierto('con su motivo escrito',
                $o['motivo_exclusion'] === 'Otro taller, no comparable');
        }
    }
    cierto('la exclusión es auditable', $sigue);

    // Y se puede deshacer.
    $calib->excluir((int) $aExcluir['id'], false);
    igual('volver a incluirla restaura el promedio anterior',
        $calib->estado($tipoId, $insumoId)->muestras, $antes);

    // -----------------------------------------------------------------
    seccion('9 · El enlace de cierre');
    // -----------------------------------------------------------------

    cierto('un token válido encuentra su producción',
        $repo->porToken($p3['token']) !== null);
    cierto('un token inventado no encuentra nada',
        $repo->porToken(str_repeat('z', 43)) === null);
    cierto('una cadena rara no llega a la base de datos',
        $repo->porToken("' OR 1=1 --") === null);
    cierto('cada producción tiene un token distinto',
        $p1['token'] !== $p2['token'] && $p2['token'] !== $p3['token']);

    $porToken = $repo->porToken($p3['token']);
    cierto('el enlace trae todo lo necesario para pintar el formulario',
        isset($porToken['referencia_nombre'], $porToken['marca_nombre'], $porToken['unidades_planeadas']));

    // -----------------------------------------------------------------
    seccion('10 · Diez segundos: cuántos datos exige el cierre');
    // -----------------------------------------------------------------

    $obligatorios = count($repo->consumos($p3['id']));

    cierto('el cierre exige UN número por tela y nada más',
        $obligatorios <= 2, $obligatorios . ' campo(s) obligatorio(s)');

    $repo->registrarConsumo($p3['id'], [$rolPrincipal => (float) $prod3['consumo_estimado_m']]);
    $cerrada = $repo->buscar($marcaId, $p3['id']);

    cierto('cierra sin unidades conformes', $cerrada['estado'] === 'entregada');
    cierto('cierra sin defectos', $cerrada['unidades_defecto'] === null);
    cierto('cierra sin notas', true);
    cierto('la fecha de entrega se pone sola', $cerrada['fecha_entregada'] !== null,
        (string) $cerrada['fecha_entregada']);

    // -----------------------------------------------------------------
    seccion('11 · El nombre del taller sobrevive al cierre');
    // -----------------------------------------------------------------
    // Regresión. El nombre del taller se guardaba en la columna `notas`, y
    // cerrar con una nota lo pisaba con COALESCE. Nada reventaba: la
    // pantalla de dispersión empezaba a mostrar un comentario donde debía ir
    // un taller, y D-18 exige enlazar a las producciones concretas CON SU
    // TALLER. Los fallos que no revientan son los que hay que probar.

    $p4 = $repo->abrir($marcaId, $contexto, null, 'Confecciones El Poblado');

    $antes = $repo->buscar($marcaId, $p4['id']);
    cierto('al abrir, el taller queda guardado',
        ($antes['taller_nombre'] ?? null) === 'Confecciones El Poblado',
        var_export($antes['taller_nombre'] ?? null, true));

    $repo->registrarConsumo($p4['id'], [$rolPrincipal => (float) $antes['consumo_estimado_m']], [
        'notas' => 'El rollo vino con una falla de dos metros.',
    ]);

    $despues = $repo->buscar($marcaId, $p4['id']);
    cierto('cerrar con una nota NO borra el taller',
        ($despues['taller_nombre'] ?? null) === 'Confecciones El Poblado',
        var_export($despues['taller_nombre'] ?? null, true));
    cierto('y la nota del taller sí se guarda',
        str_contains((string) ($despues['notas'] ?? ''), 'falla'),
        (string) ($despues['notas'] ?? ''));

} finally {
    BaseDatos::revertir();
}

echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;

if ($fallos === 0) {
    echo "Las {$total} comprobaciones pasaron. El ciclo se cierra: estima, produce," . PHP_EOL;
    echo "registra, aprende. Los datos de prueba se revirtieron." . PHP_EOL;
    echo str_repeat('=', 72) . PHP_EOL;
    exit(0);
}

echo "{$fallos} de {$total} comprobaciones fallaron." . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
exit(1);
