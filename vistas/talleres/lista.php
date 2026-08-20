<?php

/**
 * @var array<int, array<string, mixed>> $talleres
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <h1>Talleres</h1>
    <a class="boton boton-pequeno" href="<?= Vista::url('talleres/editar') ?>">Nuevo taller</a>
</div>

<div class="tarjeta">
    <p>
        Tu agenda de a quién le mandas a hacer. Sirve para que cada producción
        apunte a un taller de verdad y no a un nombre escrito a mano: así, cuando
        dos producciones no cuadran, el sistema puede decirte <strong>en cuál de
        los dos talleres</strong> pasó.
    </p>
    <p class="nota">
        Aquí no hay estrellas ni reseñas. La puntualidad no se pregunta: sale de
        comparar la fecha que pactaste con la que te entregaron. Es tu histórico,
        no la opinión de nadie.
    </p>
</div>

<section class="tarjeta">
    <table class="tabla">
        <thead>
            <tr>
                <th>Taller</th>
                <th class="ocultar-movil">Contacto</th>
                <th>Tu histórico</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($talleres as $t): ?>
                <tr>
                    <td>
                        <strong><?= Vista::escapar($t['nombre']) ?></strong>
                        <?php if ($t['propio']): ?>
                            <span class="marca-propio">tuyo</span>
                        <?php else: ?>
                            <span class="marca-estimado">del catálogo</span>
                        <?php endif; ?>
                        <span class="meta"><?= Vista::escapar($t['ciudad']) ?></span>
                    </td>
                    <td class="ocultar-movil">
                        <?php if ($t['contacto'] !== '' || $t['telefono'] !== ''): ?>
                            <?= Vista::escapar($t['contacto']) ?>
                            <?php if ($t['telefono'] !== ''): ?>
                                <span class="meta"><?= Vista::escapar($t['telefono']) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="meta">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($t['puntualidad'] !== null): ?>
                            <?= Vista::escapar($t['puntualidad']) ?>
                        <?php elseif ($t['producciones'] > 0): ?>
                            <span class="meta">
                                <?= (int) $t['producciones'] ?>
                                producci<?= $t['producciones'] === 1 ? 'ón' : 'ones' ?>,
                                todavía sin suficiente historial
                            </span>
                        <?php else: ?>
                            <span class="meta">todavía no le has mandado nada</span>
                        <?php endif; ?>
                    </td>
                    <td class="acciones">
                        <?php if ($t['propio']): ?>
                            <a href="<?= Vista::url('talleres/editar', ['id' => $t['id']]) ?>">Editar</a>
                            <?php if ($t['producciones'] === 0): ?>
                                <form method="post" action="<?= Vista::url('talleres/eliminar') ?>"
                                      onsubmit="return confirm('¿Borrar «<?= Vista::escapar($t['nombre']) ?>» de tu agenda?')">
                                    <?= Csrf::campo() ?>
                                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                    <button type="submit" class="enlace-boton enlace-peligro">Borrar</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="meta">no se edita</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
