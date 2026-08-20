<?php

/**
 * Producciones de una referencia, y el enlace que cierra cada una.
 *
 * El enlace de cierre es lo más importante de esta pantalla: la fecha
 * pactada ya está en el sistema, así que ese día basta con mandarlo y
 * que alguien escriba un número. Si registrar el consumo real cuesta
 * trabajo, no se registra — y sin ese dato la calibración no existe.
 *
 * @var array<string, mixed>|null               $referencia
 * @var \Trazo\Servicio\ContextoReferencia|null $contexto
 * @var array<int, array<string, mixed>>        $producciones
 * @var array<int, array{id: int, nombre: string, ciudad: string}> $talleres
 * @var array<int, array<string, mixed>>        $vencidas
 * @var string                                  $urlBase
 * @var bool                                    $faltanTelas
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

$fecha = static fn (mixed $v): string => $v === null || $v === ''
    ? '—'
    : Vista::escapar((string) $v);

$metros = static fn (mixed $v): string => $v === null
    ? '—'
    : number_format((float) $v, 1, ',', '.') . ' m';

?>
<div class="encabezado-seccion">
    <div>
        <h1><?= $referencia !== null ? Vista::escapar($referencia['nombre']) : 'Producciones' ?></h1>
        <p class="meta">
            <?= $referencia !== null
                ? 'Lo que mandaste a hacer y lo que gastó de verdad'
                : 'Todas las producciones de tu marca' ?>
        </p>
    </div>
    <?php if ($referencia !== null): ?>
        <div class="fila-referencia-acciones">
            <a class="boton boton-pequeno"
               href="<?= Vista::url('referencias/calibracion', ['id' => (int) $referencia['id']]) ?>">Aprendizaje</a>
            <a class="boton boton-pequeno"
               href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id']]) ?>">Resultados</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($vencidas !== []): ?>
    <section class="tarjeta tarjeta-urgente">
        <h2>
            <?= count($vencidas) === 1
                ? 'Una producción ya debería estar entregada'
                : count($vencidas) . ' producciones ya deberían estar entregadas' ?>
        </h2>
        <p>
            Manda el enlace de cierre y pide que escriban cuántos metros gastaron.
            Es un número por tela y nada más.
        </p>
        <ul class="lista-simple">
            <?php foreach ($vencidas as $v): ?>
                <li>
                    <strong><?= Vista::escapar((string) $v['referencia_nombre']) ?></strong>
                    <span class="meta">
                        pactada para el <?= $fecha($v['fecha_pactada']) ?>
                        <?php if (!empty($v['taller_nombre'])): ?>
                            · <?= Vista::escapar((string) $v['taller_nombre']) ?>
                        <?php endif; ?>
                    </span>
                    <a href="<?= Vista::url('produccion/cierre', ['t' => $v['token_cierre']]) ?>">Abrir el cierre</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($referencia !== null): ?>
    <section class="tarjeta">
        <h2>Abrir una producción</h2>

        <?php if ($faltanTelas): ?>
            <p class="nota">
                Esta referencia todavía no tiene todas sus telas asignadas. Sin saber
                sobre qué rollo se traza, no hay estimado que congelar.
                <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Complétala primero</a>.
            </p>
        <?php else: ?>
            <p>
                Al abrir una producción se congela el consumo estimado <strong>sin
                calibrar</strong>. Es contra ese número —no contra el corregido— que se
                medirá lo que gastó el taller.
            </p>
            <p class="nota">
                Si el factor se midiera contra el estimado ya corregido, cada corrección
                se compondría sobre la anterior y el promedio volvería a 1,0. El sistema
                desaprendería sin que nada fallara.
            </p>

            <details class="desplegable" open>
                <summary>Datos de la producción</summary>

                <form method="post" action="<?= Vista::url('produccion/abrir') ?>" class="rejilla-formulario">
                    <?= Csrf::campo() ?>
                    <input type="hidden" name="id" value="<?= (int) $referencia['id'] ?>">

                    <div>
                        <label for="taller">Taller <span class="pista">opcional</span></label>
                        <?php if ($talleres !== []): ?>
                            <select id="taller" name="taller_id">
                                <option value="0">— elige uno —</option>
                                <?php foreach ($talleres as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>">
                                        <?= Vista::escapar($t['nombre']) ?> · <?= Vista::escapar($t['ciudad']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="taller_nombre" maxlength="140"
                                   class="taller-otro" placeholder="O escribe otro nombre">
                        <?php else: ?>
                            <input type="text" id="taller" name="taller_nombre" maxlength="140"
                                   placeholder="Confecciones...">
                            <span class="pista">
                                <a href="<?= Vista::url('talleres') ?>">Agrégalo a tu agenda</a>
                                y la próxima vez sale en la lista.
                            </span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="pactada">Fecha pactada de entrega</label>
                        <input type="date" id="pactada" name="fecha_pactada">
                    </div>

                    <div class="alinear-abajo">
                        <button type="submit" class="boton boton-principal">Abrir</button>
                    </div>
                </form>
            </details>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="tarjeta">
    <h2><?= $producciones === [] ? 'Todavía no hay producciones' : 'Producciones' ?></h2>

    <?php if ($producciones === []): ?>
        <p class="vacio">
            Cuando mandes a hacer un lote, ábrelo aquí. Al cerrarlo, MOLDE compara lo
            que estimó con lo que el taller gastó de verdad y corrige las próximas
            estimaciones con ese histórico.
        </p>
        <p class="nota">
            Sin consumo real, MOLDE solo puede estimar desde la geometría — y lo dice.
        </p>
    <?php else: ?>
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr>
                        <?php if ($referencia === null): ?><th>Prenda</th><?php endif; ?>
                        <th>Taller</th>
                        <th class="ocultar-movil">Pactada</th>
                        <th class="ocultar-movil">Entregada</th>
                        <th class="num">Estimado</th>
                        <th class="num">Real</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($producciones as $p): ?>
                        <?php
                        $abierta = $p['estado'] === 'abierta';
                        $tarde   = $abierta
                            && !empty($p['fecha_pactada'])
                            && $p['fecha_pactada'] <= date('Y-m-d');
                        ?>
                        <tr>
                            <?php if ($referencia === null): ?>
                                <td><?= Vista::escapar((string) $p['referencia_nombre']) ?></td>
                            <?php endif; ?>

                            <td>
                                <?php if (!empty($p['taller_nombre'])): ?>
                                    <?= Vista::escapar((string) $p['taller_nombre']) ?>
                                    <?php if (empty($p['taller_id'])): ?>
                                        <span class="pista">escrito a mano</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="meta">—</span>
                                <?php endif; ?>
                                <span class="meta"><?= (int) $p['unidades_planeadas'] ?> unidades</span>
                            </td>

                            <td class="ocultar-movil"><?= $fecha($p['fecha_pactada']) ?></td>
                            <td class="ocultar-movil"><?= $fecha($p['fecha_entregada']) ?></td>
                            <td class="num"><?= $metros($p['consumo_estimado_base_m']) ?></td>
                            <td class="num"><?= $metros($p['consumo_real_m']) ?></td>

                            <td>
                                <?php if ($tarde): ?>
                                    <span class="marca-alerta">vencida</span>
                                <?php elseif ($abierta): ?>
                                    <span class="marca-estimado">abierta</span>
                                <?php elseif ($p['estado'] === 'entregada'): ?>
                                    <span class="marca-propio">cerrada</span>
                                <?php else: ?>
                                    <span class="meta"><?= Vista::escapar((string) $p['estado']) ?></span>
                                <?php endif; ?>
                            </td>

                            <td class="acciones">
                                <?php if ($abierta): ?>
                                    <a href="<?= Vista::url('produccion/cierre', ['t' => $p['token_cierre']]) ?>">Cerrar</a>
                                    <form method="post" action="<?= Vista::url('produccion/cancelar') ?>"
                                          onsubmit="return confirm('¿Cancelar esta producción?')">
                                        <?= Csrf::campo() ?>
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="enlace-boton enlace-peligro">Cancelar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="meta">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($abierta): ?>
                            <tr class="fila-referencia">
                                <td colspan="<?= $referencia === null ? 8 : 7 ?>">
                                    <label class="pista" for="enlace-<?= (int) $p['id'] ?>">
                                        Enlace de cierre — mándalo el día pactado. No pide cuenta.
                                    </label>
                                    <input class="campo-enlace" id="enlace-<?= (int) $p['id'] ?>" type="text" readonly
                                           onclick="this.select()"
                                           value="<?= Vista::escapar($urlBase . 'index.php?r=produccion/cierre&t=' . $p['token_cierre']) ?>">
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
