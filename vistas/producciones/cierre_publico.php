<?php

/**
 * Cierre de producción por enlace directo.
 *
 * ---------------------------------------------------------------------
 * DIEZ SEGUNDOS
 * ---------------------------------------------------------------------
 * Esta pantalla existe para que registrar el consumo real cueste menos
 * que no registrarlo. Si toma más de diez segundos, no ocurre — y sin
 * ese dato la calibración no existe y TRAZO es una calculadora más.
 *
 * Por eso:
 *   - Un campo obligatorio por tela. Metros gastados. Nada más.
 *   - PRECARGADO con el estimado: corregir es cambiar dos dígitos, no
 *     digitar desde cero. Y si el estimado acertó, es pulsar y ya.
 *   - inputmode decimal, para que el teléfono abra el teclado numérico.
 *   - Todo lo demás —conformes, defectos, fecha, notas— plegado. Existe
 *     para quien quiera; no estorba a quien no.
 *   - Documento autónomo: CSS embebido, cero JavaScript, cero fuentes
 *     externas. Se abre con datos móviles, de pie, en un taller.
 *
 * @var array<string, mixed>             $produccion
 * @var array<int, array<string, mixed>> $consumos
 * @var string|null                      $error
 * @var array<string, mixed>             $previo
 * @var bool                             $listo
 * @var string                           $csrf
 * @var int|null                         $atraso
 */

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$n = static fn (float $v, int $d = 1): string => number_format($v, $d, ',', '.');
// Para el atributo value de un input[type=number]: punto decimal y sin
// separador de miles, o el navegador lo considera invalido y lo pinta vacio.
$num = static fn (float $v, int $d = 1): string => number_format($v, $d, '.', '');

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Cerrar · <?= $e($produccion['referencia_nombre']) ?></title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:1.5rem 0 4rem;background:#fff;color:#1a1a1a;
     font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.env{max-width:30rem;margin:0 auto;padding:0 1.15rem}
.marca{font-size:.72rem;text-transform:uppercase;letter-spacing:.16em;color:#555;margin:0}
h1{font-size:1.35rem;margin:.2rem 0 .3rem;line-height:1.2}
.sub{margin:0 0 1.5rem;font-size:.9rem;color:#555}
.tela{margin-bottom:1.5rem}
.tela-nombre{font-size:.78rem;text-transform:uppercase;letter-spacing:.06em;color:#555;margin:0 0 .35rem}
.campo{position:relative}
input.metros{
  width:100%;padding:1rem 3.5rem 1rem 1rem;
  border:2px solid #1f5c4a;border-radius:10px;background:#fff;color:#1a1a1a;
  font:inherit;font-size:2rem;font-weight:700;text-align:right;
  font-variant-numeric:tabular-nums;
}
input.metros:focus{outline:3px solid #9ecfbe;outline-offset:1px}
.unidad{position:absolute;right:1rem;top:50%;transform:translateY(-50%);
        font-size:1.1rem;font-weight:600;color:#555;pointer-events:none}
.estimado{margin:.4rem 0 0;font-size:.82rem;color:#555}
button{
  width:100%;margin-top:.5rem;padding:1.1rem;border:0;border-radius:10px;
  background:#1f5c4a;color:#fff;font:inherit;font-size:1.1rem;font-weight:700;cursor:pointer;
}
details{margin-top:1.75rem;border-top:1px solid #ddd;padding-top:1rem}
summary{cursor:pointer;font-size:.88rem;color:#555}
label{display:block;margin:1rem 0 .25rem;font-size:.85rem;font-weight:600}
input.opc,textarea{width:100%;padding:.7rem;border:1px solid #999;border-radius:6px;
                   font:inherit;font-size:16px;background:#fff;color:#1a1a1a}
textarea{min-height:4rem;resize:vertical}
.dos{display:flex;gap:.75rem}.dos>*{flex:1}
.mal{border:2px solid #a33b2a;color:#a33b2a;padding:.8rem;border-radius:8px;
     margin-bottom:1.25rem;font-size:.9rem}
.ok{border:2px solid #1f5c4a;padding:1.15rem;border-radius:10px;margin-bottom:1.25rem}
.ok h2{margin:0 0 .4rem;font-size:1.05rem}
.res{width:100%;border-collapse:collapse;font-size:.9rem;margin-top:.75rem}
.res td{padding:.35rem 0;border-bottom:1px solid #eee}
.res td:last-child{text-align:right;font-variant-numeric:tabular-nums;font-weight:600}
.pista{font-weight:400;color:#666;font-size:.78rem}
footer{margin-top:2.5rem;font-size:.75rem;color:#888;text-align:center}
</style>
</head>
<body>
<div class="env">

<p class="marca"><?= $e($produccion['marca_nombre']) ?></p>
<h1><?= $e($produccion['referencia_nombre']) ?></h1>
<p class="sub">
    Lote de <?= (int) $produccion['unidades_planeadas'] ?> unidades
    <?php if ($produccion['fecha_pactada'] !== null): ?>
        · pactado para el <?= $e($produccion['fecha_pactada']) ?>
    <?php endif; ?>
</p>

<?php if ($listo || $produccion['estado'] === 'entregada'): ?>

    <div class="ok">
        <h2>Listo, quedó registrado.</h2>
        <p style="margin:0;font-size:.9rem">
            Las próximas estimaciones de esta prenda ya lo tienen en cuenta.
        </p>

        <table class="res">
            <?php foreach ($consumos as $c): ?>
                <tr>
                    <td><?= $e(ucfirst($c['rol'])) ?></td>
                    <td>
                        <?= $c['consumo_real_m'] !== null ? $n((float) $c['consumo_real_m'], 1) : '—' ?> m
                        <span class="pista">
                            (estimado <?= $n((float) $c['consumo_estimado_m'], 1) ?>)
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($atraso !== null): ?>
                <tr>
                    <td>Entrega</td>
                    <td>
                        <?php if ($atraso > 0): ?>
                            <?= $atraso ?> <?= $atraso === 1 ? 'día tarde' : 'días tarde' ?>
                        <?php elseif ($atraso < 0): ?>
                            <?= abs($atraso) ?> <?= $atraso === -1 ? 'día antes' : 'días antes' ?>
                        <?php else: ?>
                            a tiempo
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <footer>Puedes cerrar esta página.</footer>

<?php else: ?>

    <?php if ($error !== null): ?>
        <p class="mal"><?= $e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="index.php?r=produccion/registrar">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="t" value="<?= $e($produccion['token_cierre']) ?>">

        <?php foreach ($consumos as $c): ?>
            <?php $rol = (string) $c['rol']; ?>
            <div class="tela">
                <p class="tela-nombre">Metros de <?= $e($c['insumo_nombre']) ?></p>
                <div class="campo">
                    <input class="metros" type="number" step="0.1" min="0.1"
                           inputmode="decimal" required
                           name="metros[<?= $e($rol) ?>]"
                           value="<?= $e($previo['metros'][$rol] ?? $num((float) $c['consumo_estimado_m'], 1)) ?>">
                    <span class="unidad">m</span>
                </div>
                <p class="estimado">
                    Veníamos estimando <strong><?= $n((float) $c['consumo_estimado_m'], 1) ?> m</strong>.
                    Si gastaste eso, solo pulsa el botón.
                </p>
            </div>
        <?php endforeach; ?>

        <button type="submit">Registrar y cerrar</button>

        <details>
            <summary>Añadir detalles (opcional)</summary>

            <div class="dos">
                <div>
                    <label for="conf">Unidades buenas</label>
                    <input class="opc" type="number" id="conf" name="unidades_conformes"
                           min="0" step="1" inputmode="numeric"
                           value="<?= $e($previo['unidades_conformes'] ?? '') ?>">
                </div>
                <div>
                    <label for="def">Con defecto</label>
                    <input class="opc" type="number" id="def" name="unidades_defecto"
                           min="0" step="1" inputmode="numeric"
                           value="<?= $e($previo['unidades_defecto'] ?? '') ?>">
                </div>
            </div>

            <label for="fecha">Fecha de entrega <span class="pista">si no fue hoy</span></label>
            <input class="opc" type="date" id="fecha" name="fecha_entregada"
                   value="<?= $e($previo['fecha_entregada'] ?? '') ?>">

            <label for="notas">Notas</label>
            <textarea class="opc" id="notas" name="notas" maxlength="1000"><?= $e($previo['notas'] ?? '') ?></textarea>
        </details>
    </form>

    <footer>
        La puntualidad la calcula TRAZO comparando la fecha pactada con la de
        entrega. No hay que calificar a nadie.
    </footer>

<?php endif; ?>

</div>
</body>
</html>
