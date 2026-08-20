<?php

/**
 * Ficha técnica para imprimir.
 *
 * ---------------------------------------------------------------------
 * ESTE DOCUMENTO NO SE VE EN UNA PANTALLA
 * ---------------------------------------------------------------------
 * Se imprime, se fotocopia y termina arrugado al lado de una máquina
 * plana. Por eso:
 *
 *   - Cero color de fondo y cero gradientes. En una fotocopia un gris
 *     claro se convierte en ruido o desaparece; en las dos formas, la
 *     información que dependía de él se pierde.
 *   - Cero jerarquía por tono. Todo es negro sobre blanco.
 *   - La jerarquía la dan PESO tipográfico, REGLAS horizontales y
 *     ESPACIADO, que sobreviven a cualquier fotocopiadora.
 *   - Maquetación con tablas. Que Dompdf no soporte flex ni grid deja de
 *     ser un obstáculo: para un documento tabular las tablas son la
 *     herramienta correcta, no un apaño.
 *   - DejaVu Sans, que Dompdf trae incorporada y resuelve bien las
 *     tildes, la ñ y los símbolos (², ×).
 *   - El código de referencia y la versión van en el pie de TODAS las
 *     páginas: una hoja suelta en un taller tiene que poder
 *     identificarse sola.
 *
 * @var array<string, mixed> $f  Snapshot congelado de la ficha
 * @var int                  $version
 * @var string|null          $enlace
 */

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$n = static fn (float $v, int $d = 1): string => number_format($v, $d, ',', '.');

$tallas = $f['tallas'];

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 16mm 14mm 20mm; }

    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 8.5pt;
        line-height: 1.4;
        color: #000;
    }

    /* Pie repetido en todas las páginas: una hoja suelta tiene que
       poder identificarse sin las demás. */
    .pie {
        position: fixed;
        bottom: -12mm;
        left: 0;
        right: 0;
        font-size: 7pt;
        border-top: 0.5pt solid #000;
        padding-top: 2mm;
    }
    .pie td { border: none; padding: 0; }

    h1 { font-size: 16pt; margin: 0 0 1mm; font-weight: bold; }

    /* No se persigue que la ficha quepa en una hoja: el número de páginas
       depende de cuántos insumos y procesos tenga cada referencia, así
       que apretarla para que quepa HOY produce un documento que se rompe
       con la siguiente. Lo que sí se controla es DÓNDE corta: ninguna
       tabla se parte y ningún título queda huérfano al final de una hoja.
       Y el pie identifica cada página por separado, porque en un taller
       las hojas se separan. */
    h2 {
        font-size: 9pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        margin: 5mm 0 1.5mm;
        padding-bottom: 0.8mm;
        border-bottom: 1pt solid #000;
        page-break-after: avoid;
    }

    /* Ninguna tabla se parte por la mitad si puede evitarse: media tabla
       de medidas al final de una hoja es inservible. */
    table.datos, table.pares { page-break-inside: avoid; }

    .cabecera { border-bottom: 2pt solid #000; padding-bottom: 3mm; margin-bottom: 2mm; }
    .cabecera td { border: none; padding: 0; vertical-align: bottom; }
    .marca { font-size: 8pt; text-transform: uppercase; letter-spacing: 0.14em; }
    .codigo { font-size: 11pt; font-weight: bold; }
    .subtitulo { font-size: 8.5pt; }

    table { width: 100%; border-collapse: collapse; }

    /* Tabla de datos: reglas finas, sin relleno de fondo. */
    table.datos th, table.datos td {
        border-bottom: 0.5pt solid #666;
        padding: 1.4mm 2mm 1.4mm 0;
        text-align: left;
        vertical-align: top;
    }
    table.datos th {
        font-size: 7.5pt;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1pt solid #000;
        white-space: nowrap;
    }
    table.datos tr.total td { border-top: 1pt solid #000; border-bottom: none; font-weight: bold; }

    /* El padding izquierdo separa columnas numéricas contiguas: sin él,
       dos cabeceras cortas se leen como una sola palabra. */
    .num { text-align: right; padding: 1.4mm 0 1.4mm 3mm !important; white-space: nowrap; }
    .fuerte { font-weight: bold; }
    .talla-base { text-decoration: underline; }

    /* Pares etiqueta/valor sin fondo, separados por una regla. */
    table.pares td { border-bottom: 0.5pt solid #999; padding: 1.4mm 2mm 1.4mm 0; vertical-align: top; }
    table.pares td.etiqueta { width: 32mm; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.05em; }

    .nota { font-size: 7.5pt; margin: 1.5mm 0 0; }
    .aviso-medidas { border: 0.5pt solid #000; padding: 1.8mm; margin-top: 2mm; font-size: 7.5pt; }

    .enlace { font-family: "DejaVu Sans Mono", monospace; font-size: 7pt; word-wrap: break-word; }
</style>
</head>
<body>

<!-- Pie de todas las páginas -->
<table class="pie">
    <tr>
        <td><?= $e($f['referencia']['codigo'] ?? $f['referencia']['nombre']) ?>
            · v<?= (int) $version ?>
            · <?= $e($f['marca']) ?></td>
        <td style="text-align:right">Generada <?= $e($f['generada_en']) ?></td>
    </tr>
</table>

<!-- ================================================================ -->
<table class="cabecera">
    <tr>
        <td>
            <p class="marca"><?= $e($f['marca']) ?></p>
            <h1><?= $e($f['referencia']['nombre']) ?></h1>
            <p class="subtitulo">
                <?= $e($f['referencia']['tipo_prenda']) ?>
                · Talla base <?= $e($f['referencia']['talla_base']) ?>
                · Lote de <?= (int) $f['unidades'] ?> unidades
            </p>
        </td>
        <td style="text-align:right; width:38mm">
            <?php if (!empty($f['referencia']['codigo'])): ?>
                <p class="codigo"><?= $e($f['referencia']['codigo']) ?></p>
            <?php endif; ?>
            <p class="subtitulo">Ficha técnica v<?= (int) $version ?></p>
        </td>
    </tr>
</table>

<!-- ================================================================ -->
<h2>Tela</h2>

<table class="datos">
    <thead>
        <tr>
            <th>Uso</th>
            <th>Material</th>
            <th>Composición</th>
            <th class="num">Ancho</th>
            <th class="num">Gramaje</th>
            <th class="num">Consumo lote</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($f['telas'] as $tela): ?>
            <tr>
                <td class="fuerte"><?= $e(ucfirst($tela['rol'])) ?></td>
                <td><?= $e($tela['nombre']) ?></td>
                <td><?= $e($tela['composicion'] ?? '—') ?></td>
                <td class="num"><?= $tela['ancho_cm'] !== null ? $n((float) $tela['ancho_cm'], 0) . ' cm' : '—' ?></td>
                <td class="num"><?= $tela['gramaje'] !== null ? $n((float) $tela['gramaje'], 0) . ' g/m²' : '—' ?></td>
                <td class="num fuerte"><?= $tela['consumo_m'] !== null ? $n((float) $tela['consumo_m'], 1) . ' m' : '—' ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p class="nota">
    El consumo indicado ya incluye <?= $n((float) $f['merma_pct'], 0) ?> % de merma.
    Confirmar contra el trazo real antes de cortar.
</p>

<!-- ================================================================ -->
<h2>Medidas por talla · prenda terminada, en plano, en centímetros</h2>

<table class="datos">
    <thead>
        <tr>
            <th>Punto de medida</th>
            <?php foreach ($tallas as $talla): ?>
                <th class="num <?= $talla === $f['referencia']['talla_base'] ? 'talla-base' : '' ?>">
                    <?= $e($talla) ?>
                </th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($f['medidas'] as $fila): ?>
            <tr>
                <td><?= $e($fila['medida']) ?></td>
                <?php foreach ($tallas as $talla): ?>
                    <td class="num"><?= $n((float) ($fila['valores'][$talla] ?? 0), 1) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="aviso-medidas">
    <span class="fuerte">Tolerancia:</span> ± 1 cm en largos y anchos, ± 0,5 cm en cuellos y puños.
    La talla subrayada es la talla base: es la que se aprueba primero y contra la
    que se escalan las demás.
</div>

<!-- ================================================================ -->
<h2>Curva de producción</h2>

<table class="datos">
    <thead>
        <tr>
            <th>Talla</th>
            <?php foreach ($tallas as $talla): ?>
                <th class="num"><?= $e($talla) ?></th>
            <?php endforeach; ?>
            <th class="num">Total</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Unidades</td>
            <?php foreach ($tallas as $talla): ?>
                <td class="num fuerte"><?= (int) ($f['curva'][$talla] ?? 0) ?></td>
            <?php endforeach; ?>
            <td class="num fuerte"><?= (int) $f['unidades'] ?></td>
        </tr>
    </tbody>
</table>

<!-- ================================================================ -->
<?php if ($f['insumos'] !== []): ?>
    <h2>Insumos</h2>

    <table class="datos">
        <thead>
            <tr>
                <th>Insumo</th>
                <th>Tipo</th>
                <th>Especificación</th>
                <th class="num">Por prenda</th>
                <th class="num">Total lote</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($f['insumos'] as $insumo): ?>
                <tr>
                    <td class="fuerte"><?= $e($insumo['nombre']) ?></td>
                    <td><?= $e(ucfirst($insumo['categoria'])) ?></td>
                    <td><?= $e($insumo['composicion'] ?? '—') ?></td>
                    <td class="num"><?= $n((float) $insumo['cantidad'], 2) ?></td>
                    <td class="num"><?= $n((float) $insumo['cantidad'] * (int) $f['unidades'], 0) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- ================================================================ -->
<?php if ($f['procesos'] !== []): ?>
    <h2>Procesos de confección</h2>

    <table class="pares">
        <?php foreach ($f['procesos'] as $proceso): ?>
            <tr>
                <td class="etiqueta"><?= $e($proceso['nombre']) ?></td>
                <td><?= $e($proceso['especificacion'] ?? 'Según muestra aprobada.') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<!-- ================================================================ -->
<h2>Para cotizar</h2>

<?php if ($enlace !== null): ?>
    <table class="pares">
        <tr>
            <td class="etiqueta">Enlace</td>
            <td class="enlace"><?= $e($enlace) ?></td>
        </tr>
        <tr>
            <td class="etiqueta">Cómo</td>
            <td>
                Abre el enlace en el celular. No necesitas cuenta ni instalar nada.
                Ahí puedes enviar tu cotización por unidad y el tiempo de entrega.
            </td>
        </tr>
    </table>
<?php endif; ?>

<p class="nota">
    Documento generado por TRAZO. Cualquier cambio en las medidas o en la tela
    genera una versión nueva: verifica que estás trabajando sobre la
    <span class="fuerte">v<?= (int) $version ?></span>.
</p>

</body>
</html>
