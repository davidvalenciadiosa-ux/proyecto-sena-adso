<?php

/**
 * Qué ha aprendido el sistema sobre una prenda, y de dónde.
 *
 * @var array<string, mixed>              $referencia
 * @var \Trazo\Servicio\ContextoReferencia $contexto
 * @var array<string, array<string, mixed>> $telas
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <div>
        <h1><?= Vista::escapar($referencia['nombre']) ?></h1>
        <p class="meta">Qué ha aprendido TRAZO de tus producciones</p>
    </div>
    <div class="fila-referencia-acciones">
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/producciones', ['id' => (int) $referencia['id']]) ?>">Producciones</a>
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id']]) ?>">Resultados</a>
    </div>
</div>

<?php foreach ($telas as $rol => $tela): ?>
    <?php $r = $tela['resumen']; ?>
    <section class="tarjeta">
        <h2><?= Vista::escapar($tela['nombre']) ?> <span class="pista">· <?= Vista::escapar($rol) ?></span></h2>

        <?php if ($r['muestras'] === 0): ?>

            <p class="nota">
                Todavía no hay ninguna producción cerrada con esta tela. Hasta que la
                haya, TRAZO estima solo desde la geometría y lo dice.
            </p>

        <?php else: ?>

            <div class="panel-consumo" style="position:static;margin-bottom:1rem">
                <div class="consumo-telas">
                    <div class="consumo-tela">
                        <p class="consumo-rol">Ajuste aplicado</p>
                        <p class="consumo-cifra">
                            <?= $r['factor'] >= 1 ? '+' : '−' ?><?= Vista::numero(abs($r['factor'] - 1) * 100, 1) ?><span class="unidad"> %</span>
                        </p>
                        <p class="consumo-detalle">
                            <?= $r['calibrado']
                                ? 'sobre ' . $r['muestras'] . ' producciones'
                                : 'todavía sin aplicar' ?>
                        </p>
                    </div>
                </div>
                <div class="consumo-costo">
                    <p class="consumo-rol">Qué significa</p>
                    <p class="consumo-detalle" style="font-size:.88rem">
                        <?= Vista::escapar((string) ($r['descripcion'] ?? 'Sin ajuste declarado.')) ?>
                    </p>
                </div>
            </div>

            <?php if ($r['dispersion'] !== null): ?>
                <div class="aviso aviso-aviso">
                    <p style="margin:0 0 .5rem"><?= Vista::escapar($r['dispersion']) ?></p>

                    <?php if ($r['extremos'] !== null): ?>
                        <p class="nota" style="margin:0 0 .35rem">
                            <strong>Compara estas dos producciones:</strong> si fueron talleres
                            distintos o rollos distintos, el promedio no describe ninguna de
                            las dos y no hay que ajustarlo, hay que entenderlo.
                        </p>
                        <table class="tabla">
                            <tbody>
                                <?php foreach (['minima' => 'La que menos gastó', 'maxima' => 'La que más gastó'] as $k => $etiqueta): ?>
                                    <?php $o = $r['extremos'][$k]; ?>
                                    <tr>
                                        <td>
                                            <strong><?= Vista::escapar($etiqueta) ?></strong><br>
                                            <span class="meta-inline">
                                                Producción #<?= (int) $o['produccion_id'] ?>
                                                <?php if ($o['taller'] !== null): ?>
                                                    · <?= Vista::escapar($o['taller']) ?>
                                                <?php endif; ?>
                                                <?php if ($o['fecha_entregada'] !== null): ?>
                                                    · <?= Vista::escapar($o['fecha_entregada']) ?>
                                                <?php endif; ?>
                                                · <?= (int) $o['unidades_planeadas'] ?> und
                                            </span>
                                        </td>
                                        <td class="num">
                                            <?= Vista::numero((float) $o['real_m'], 1) ?> m<br>
                                            <span class="meta-inline">
                                                contra <?= Vista::numero((float) $o['base'], 1) ?> ·
                                                factor <?= Vista::numero((float) $o['factor'], 2) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <?php if ($tela['observaciones'] !== []): ?>
            <h3 class="subtitulo-tabla">De dónde sale</h3>
            <div class="tabla-envoltura">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Producción</th>
                            <th class="num">Estimado</th>
                            <th class="num">Real</th>
                            <th class="num">Factor</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tela['observaciones'] as $o): ?>
                            <?php
                            $fuera = (int) $o['incluida'] === 0 || $o['atipica'];
                            ?>
                            <tr<?= $fuera ? ' class="fila-excluida"' : '' ?>>
                                <td>
                                    #<?= (int) $o['produccion_id'] ?>
                                    <?php if ($o['taller'] !== null): ?>
                                        · <?= Vista::escapar($o['taller']) ?>
                                    <?php endif; ?>
                                    <br>
                                    <span class="meta-inline">
                                        <?= Vista::escapar((string) ($o['fecha_entregada'] ?? '')) ?>
                                        · <?= (int) $o['unidades_planeadas'] ?> und
                                    </span>
                                    <?php if ($o['atipica']): ?>
                                        <br><span class="marca-alerta">atípica · fuera del promedio</span>
                                    <?php elseif ((int) $o['incluida'] === 0): ?>
                                        <br><span class="marca-estimado">excluida</span>
                                        <?php if ($o['motivo_exclusion'] !== null): ?>
                                            <span class="meta-inline"><?= Vista::escapar($o['motivo_exclusion']) ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="num"><?= Vista::numero((float) $o['base'], 1) ?> m</td>
                                <td class="num"><?= Vista::numero((float) $o['real_m'], 1) ?> m</td>
                                <td class="num">
                                    <span class="<?= (float) $o['factor'] > 1 ? 'delta-sube' : 'delta-baja' ?>">
                                        <?= Vista::numero((float) $o['factor'], 2) ?>
                                    </span>
                                </td>
                                <td class="num">
                                    <?php if (!$o['atipica']): ?>
                                        <form method="post" action="<?= Vista::url('produccion/excluir') ?>">
                                            <?= Csrf::campo() ?>
                                            <input type="hidden" name="consumo_id" value="<?= (int) $o['id'] ?>">
                                            <input type="hidden" name="referencia_id" value="<?= (int) $referencia['id'] ?>">
                                            <input type="hidden" name="accion"
                                                   value="<?= (int) $o['incluida'] === 1 ? 'excluir' : 'incluir' ?>">
                                            <?php if ((int) $o['incluida'] === 1): ?>
                                                <input type="hidden" name="motivo" value="No comparable con las demás">
                                            <?php endif; ?>
                                            <button type="submit" class="enlace-boton">
                                                <?= (int) $o['incluida'] === 1 ? 'excluir' : 'incluir' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="nota">
                Una muestra excluida no se borra: sigue aquí con su motivo, y el
                promedio se reconstruye desde cero cada vez. Así un dato mal digitado
                se puede corregir y el factor se arregla solo.
            </p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<section class="tarjeta">
    <h2>Cómo funciona esto</h2>
    <p class="nota">
        El factor sale de dividir lo que el taller gastó entre lo que TRAZO estimó
        <strong>sin calibrar</strong>. Nunca contra el estimado ya corregido: si se
        midiera contra ese, cada factor se compondría sobre el anterior y el promedio
        acabaría volviendo a 1,0 — el sistema desaprendería lo que había aprendido.
    </p>
    <p class="nota">
        Hacen falta al menos <strong>2 producciones</strong> antes de aplicar ningún
        ajuste. Una sola no distingue una tendencia de un accidente: un corte mal
        tendido, un rollo con falla, una talla que se rehízo. Hasta entonces TRAZO
        estima en crudo y lo dice, que es preferible a fingir precisión.
    </p>
</section>
