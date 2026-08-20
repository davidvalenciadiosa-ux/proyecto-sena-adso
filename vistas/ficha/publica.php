<?php

/**
 * Vista pública de la ficha. La abre el taller, sin cuenta.
 *
 * ---------------------------------------------------------------------
 * QUIÉN ABRE ESTO Y EN QUÉ CONDICIONES
 * ---------------------------------------------------------------------
 * Un taller satélite, con datos móviles, en un celular viejo, entre dos
 * trabajos. Si tarda o le pide algo raro, cierra la pestaña y escribe
 * por WhatsApp preguntando — y entonces el enlace no sirvió de nada.
 *
 * Por eso este documento es AUTÓNOMO:
 *   - El CSS va embebido. Cero hojas externas: una petición menos.
 *   - Cero JavaScript. No hay nada aquí que lo necesite.
 *   - Cero fuentes externas. Se usa la tipografía del sistema, que ya
 *     está en el teléfono y se pinta al instante.
 *   - Cero imágenes.
 *   - Cero cuenta, cero instalación, cero registro.
 *
 * No hereda de plantilla.php a propósito: esa plantilla trae la barra de
 * navegación de la aplicación y una hoja de estilos aparte, y ninguna de
 * las dos cosas le sirve a quien solo viene a cotizar.
 *
 * @var array<string, mixed> $f         Snapshot congelado
 * @var array<string, mixed> $ficha
 * @var string               $token
 * @var string|null          $enviado   Mensaje de confirmación
 * @var string|null          $error
 * @var array<string, mixed> $previo    Lo que el taller ya había escrito
 * @var string               $csrf
 */

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$n = static fn (float $v, int $d = 1): string => number_format($v, $d, ',', '.');

$tallas = $f['tallas'];

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $e($f['referencia']['nombre']) ?> · Ficha técnica</title>
<style>
/* Todo el estilo va aquí embebido: una petición menos en una conexión
   móvil mala. La hoja completa pesa menos que el saludo de un CDN. */
*{box-sizing:border-box}
body{
  margin:0;padding:0 0 3rem;
  font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
  color:#1a1a1a;background:#fff;
}
.env{max-width:44rem;margin:0 auto;padding:0 1rem}
header{border-bottom:3px solid #1a1a1a;padding:1.25rem 0 1rem;margin-bottom:1.25rem}
.marca{font-size:.72rem;text-transform:uppercase;letter-spacing:.16em;color:#555;margin:0}
h1{font-size:1.5rem;margin:.15rem 0 .35rem;line-height:1.2}
.sub{margin:0;font-size:.9rem;color:#555}
.cod{display:inline-block;border:1px solid #bbb;border-radius:3px;padding:0 .35rem;
     font-family:ui-monospace,monospace;font-size:.8rem}
h2{font-size:.8rem;text-transform:uppercase;letter-spacing:.09em;
   margin:1.75rem 0 .5rem;padding-bottom:.3rem;border-bottom:2px solid #1a1a1a}
table{width:100%;border-collapse:collapse;font-size:.88rem}
th,td{text-align:left;padding:.5rem .5rem .5rem 0;border-bottom:1px solid #ddd;vertical-align:top}
th{font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:#555;
   border-bottom:2px solid #1a1a1a;white-space:nowrap}
/* padding-left separa columnas numéricas contiguas: sin él, dos
   cabeceras cortas quedan pegadas y se leen como una sola palabra. */
.num{text-align:right;padding:.5rem 0 .5rem .6rem;white-space:nowrap;font-variant-numeric:tabular-nums}
.b{font-weight:600}
.scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
.nota{font-size:.8rem;color:#555;margin:.6rem 0 0}
.caja{border:1px solid #1a1a1a;padding:.8rem;margin-top:1rem;font-size:.85rem}
form{margin-top:.5rem}
label{display:block;margin:.9rem 0 .25rem;font-size:.85rem;font-weight:600}
input,textarea{
  width:100%;padding:.7rem;border:1px solid #999;border-radius:6px;
  font:inherit;font-size:16px;   /* 16px o iOS hace zoom al enfocar */
  background:#fff;color:#1a1a1a;
}
textarea{min-height:5rem;resize:vertical}
.pista{font-weight:400;color:#666;font-size:.78rem}
button{
  width:100%;margin-top:1.25rem;padding:.9rem;border:0;border-radius:6px;
  background:#1f5c4a;color:#fff;font:inherit;font-size:1rem;font-weight:600;cursor:pointer;
}
.ok{border:2px solid #1f5c4a;padding:1rem;margin-bottom:1.25rem;font-size:.95rem}
.mal{border:2px solid #a33b2a;color:#a33b2a;padding:.8rem;margin-bottom:1rem;font-size:.9rem}
.oculto{position:absolute;left:-9999px}
footer{margin-top:2.5rem;padding-top:1rem;border-top:1px solid #ddd;font-size:.75rem;color:#777}
a{color:#1f5c4a}
@media(min-width:34rem){.dos{display:flex;gap:1rem}.dos>*{flex:1}}
</style>
</head>
<body>
<div class="env">

<header>
    <p class="marca"><?= $e($f['marca']) ?></p>
    <h1><?= $e($f['referencia']['nombre']) ?></h1>
    <p class="sub">
        <?php if (!empty($f['referencia']['codigo'])): ?>
            <span class="cod"><?= $e($f['referencia']['codigo']) ?></span>
        <?php endif; ?>
        <?= $e($f['referencia']['tipo_prenda']) ?>
        · <?= (int) $f['unidades'] ?> unidades
        · ficha v<?= (int) $ficha['version'] ?>
    </p>
</header>

<?php if ($enviado !== null): ?>
    <div class="ok">
        <strong>Cotización enviada.</strong><br>
        <?= $e($enviado) ?>
    </div>
<?php endif; ?>

<h2>Tela</h2>
<div class="scroll">
<table>
    <thead>
        <tr><th>Uso</th><th>Material</th><th class="num">Ancho</th><th class="num">Consumo</th></tr>
    </thead>
    <tbody>
    <?php foreach ($f['telas'] as $tela): ?>
        <tr>
            <td class="b"><?= $e(ucfirst($tela['rol'])) ?></td>
            <td>
                <?= $e($tela['nombre']) ?>
                <?php if (!empty($tela['composicion'])): ?>
                    <br><span class="nota"><?= $e($tela['composicion']) ?></span>
                <?php endif; ?>
            </td>
            <td class="num"><?= $tela['ancho_cm'] !== null ? $n((float) $tela['ancho_cm'], 0) . ' cm' : '—' ?></td>
            <td class="num b"><?= $tela['consumo_m'] !== null ? $n((float) $tela['consumo_m'], 1) . ' m' : '—' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="nota">El consumo ya incluye <?= $n((float) $f['merma_pct'], 0) ?> % de merma.</p>

<h2>Medidas por talla · en cm, prenda terminada en plano</h2>
<div class="scroll">
<table>
    <thead>
        <tr>
            <th>Punto de medida</th>
            <?php foreach ($tallas as $t): ?><th class="num"><?= $e($t) ?></th><?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($f['medidas'] as $fila): ?>
        <tr>
            <td><?= $e($fila['medida']) ?></td>
            <?php foreach ($tallas as $t): ?>
                <td class="num"><?= $n((float) ($fila['valores'][$t] ?? 0), 1) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="nota">Tolerancia ± 1 cm en largos y anchos, ± 0,5 cm en cuellos y puños.
   Talla base: <?= $e($f['referencia']['talla_base']) ?>.</p>

<h2>Curva de producción</h2>
<div class="scroll">
<table>
    <thead>
        <tr><?php foreach ($tallas as $t): ?><th class="num"><?= $e($t) ?></th><?php endforeach; ?><th class="num">Total</th></tr>
    </thead>
    <tbody>
        <tr>
            <?php foreach ($tallas as $t): ?>
                <td class="num b"><?= (int) ($f['curva'][$t] ?? 0) ?></td>
            <?php endforeach; ?>
            <td class="num b"><?= (int) $f['unidades'] ?></td>
        </tr>
    </tbody>
</table>
</div>

<?php if ($f['insumos'] !== []): ?>
    <h2>Insumos</h2>
    <div class="scroll">
    <table>
        <thead><tr><th>Insumo</th><th>Especificación</th><th class="num">Por prenda</th></tr></thead>
        <tbody>
        <?php foreach ($f['insumos'] as $i): ?>
            <tr>
                <td class="b"><?= $e($i['nombre']) ?></td>
                <td><?= $e($i['composicion'] ?? ucfirst($i['categoria'])) ?></td>
                <td class="num"><?= $n((float) $i['cantidad'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php if ($f['procesos'] !== []): ?>
    <h2>Procesos</h2>
    <table>
        <tbody>
        <?php foreach ($f['procesos'] as $p): ?>
            <tr>
                <td class="b" style="width:30%"><?= $e($p['nombre']) ?></td>
                <td><?= $e($p['especificacion'] ?? 'Según muestra aprobada.') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- =============================================================== -->
<h2>Enviar cotización</h2>

<?php if ($enviado !== null): ?>

    <p>Ya recibimos tu cotización para esta ficha. Si necesitas corregir algo,
       comunícate directamente con <?= $e($f['marca']) ?>.</p>

<?php else: ?>

    <p class="nota">Solo el costo de confección por prenda. La tela y los insumos
       los pone la marca.</p>

    <?php if ($error !== null): ?>
        <p class="mal"><?= $e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="index.php?r=ficha/cotizar">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="t" value="<?= $e($token) ?>">

        <!-- Trampa para robots: una persona no ve este campo y no lo llena. -->
        <div class="oculto" aria-hidden="true">
            <label for="sitio">No llenar</label>
            <input type="text" id="sitio" name="sitio" tabindex="-1" autocomplete="off">
        </div>

        <label for="taller">Nombre del taller</label>
        <input type="text" id="taller" name="taller_nombre" required maxlength="140"
               value="<?= $e($previo['taller_nombre'] ?? '') ?>">

        <label for="contacto">Teléfono o WhatsApp <span class="pista">opcional</span></label>
        <input type="text" id="contacto" name="contacto" maxlength="160"
               inputmode="tel" value="<?= $e($previo['contacto'] ?? '') ?>">

        <div class="dos">
            <div>
                <label for="costo">Costo por prenda <span class="pista">en pesos</span></label>
                <input type="number" id="costo" name="costo_confeccion_unitario" required
                       min="1" step="1" inputmode="numeric"
                       value="<?= $e($previo['costo_confeccion_unitario'] ?? '') ?>">
            </div>
            <div>
                <label for="dias">Días de entrega</label>
                <input type="number" id="dias" name="dias_entrega" min="1" max="365" step="1"
                       inputmode="numeric" value="<?= $e($previo['dias_entrega'] ?? '') ?>">
            </div>
        </div>

        <label for="obs">Observaciones <span class="pista">opcional</span></label>
        <textarea id="obs" name="observaciones" maxlength="1000"><?= $e($previo['observaciones'] ?? '') ?></textarea>

        <button type="submit">Enviar cotización</button>
    </form>

<?php endif; ?>

<footer>
    Ficha v<?= (int) $ficha['version'] ?> generada el <?= $e($f['generada_en']) ?>.
    Si la marca cambia las medidas o la tela, te enviará un enlace nuevo.<br>
    <a href="index.php?r=ficha/pdf&amp;t=<?= $e($token) ?>">Descargar en PDF para imprimir</a>
    · Documento generado por TRAZO.
</footer>

</div>
</body>
</html>
