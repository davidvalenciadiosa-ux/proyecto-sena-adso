<?php

/**
 * @var array<string, mixed>             $referencia
 * @var array<int, array<string, mixed>> $fichas
 * @var array<int, array<string, mixed>> $cotizaciones
 * @var string                           $urlBase
 * @var bool                             $faltanTelas
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <div>
        <h1><?= Vista::escapar($referencia['nombre']) ?></h1>
        <p class="meta">Ficha técnica y cotizaciones</p>
    </div>
    <div class="fila-referencia-acciones">
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id']]) ?>">Resultados</a>
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Editar</a>
    </div>
</div>

<?php if ($faltanTelas): ?>
    <div class="aviso aviso-aviso">
        Faltan telas por elegir. La ficha necesita el ancho de rollo para calcular
        el consumo.
        <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Completar</a>
    </div>
<?php else: ?>

<section class="tarjeta">
    <h2>Generar una versión</h2>
    <p class="nota">
        Cada versión congela las medidas, la tela y la curva tal como están ahora.
        El taller que abra un enlace verá siempre lo que cotizó, aunque después
        cambies algo: por eso los cambios exigen una versión nueva.
    </p>

    <form method="post" action="<?= Vista::url('referencias/fichas/emitir') ?>">
        <?= Csrf::campo() ?>
        <input type="hidden" name="id" value="<?= (int) $referencia['id'] ?>">
        <button type="submit" class="boton boton-principal">
            <?= $fichas === [] ? 'Generar la ficha' : 'Generar una versión nueva' ?>
        </button>
    </form>
</section>

<?php endif; ?>

<?php if ($fichas !== []): ?>
    <section class="tarjeta">
        <h2>Versiones</h2>

        <div class="lista-tarjetas">
            <?php foreach ($fichas as $ficha): ?>
                <?php $enlace = $urlBase . 'index.php?r=ficha&t=' . $ficha['token_publico']; ?>
                <article class="version-ficha<?= $ficha['revocada_en'] !== null ? ' version-revocada' : '' ?>">
                    <div class="version-cabecera">
                        <span class="version-numero">v<?= (int) $ficha['version'] ?></span>
                        <span class="meta">
                            <?= Vista::escapar(substr((string) $ficha['generada_en'], 0, 16)) ?>
                            <?php if ((int) $ficha['cotizaciones'] > 0): ?>
                                · <strong><?= (int) $ficha['cotizaciones'] ?></strong> cotizaciones
                            <?php endif; ?>
                            <?php if ($ficha['revocada_en'] !== null): ?>
                                · <span class="marca-alerta">anulada</span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if ($ficha['revocada_en'] === null): ?>
                        <label class="etiqueta-enlace" for="e<?= (int) $ficha['id'] ?>">
                            Enlace para el taller
                        </label>
                        <input class="campo-enlace" id="e<?= (int) $ficha['id'] ?>" type="text" readonly
                               onclick="this.select()" value="<?= Vista::escapar($enlace) ?>">
                        <p class="nota">Abre sin cuenta y sin instalar nada. Toca para seleccionar y copiar.</p>
                    <?php endif; ?>

                    <div class="fila-referencia-acciones">
                        <a class="boton boton-pequeno"
                           href="<?= Vista::url('ficha/pdf', ['id' => (int) $ficha['id']]) ?>"
                           target="_blank" rel="noopener">Ver PDF</a>

                        <?php if ($ficha['revocada_en'] === null): ?>
                            <a class="boton boton-pequeno" href="<?= Vista::escapar($enlace) ?>"
                               target="_blank" rel="noopener">Abrir como el taller</a>

                            <form method="post" action="<?= Vista::url('referencias/fichas/revocar') ?>"
                                  onsubmit="return confirm('El enlace dejará de abrir para quien lo tenga. ¿Anularlo?');">
                                <?= Csrf::campo() ?>
                                <input type="hidden" name="ficha_id" value="<?= (int) $ficha['id'] ?>">
                                <button type="submit" class="boton boton-pequeno boton-peligro">Anular</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($cotizaciones !== []): ?>
    <section class="tarjeta">
        <h2>Cotizaciones recibidas</h2>

        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Taller</th>
                        <th class="num">Por prenda</th>
                        <th class="num ocultar-movil">Días</th>
                        <th class="ocultar-movil">Recibida</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $menor = min(array_map(
                        static fn (array $c): float => (float) $c['costo_confeccion_unitario'],
                        $cotizaciones
                    ));
                    ?>
                    <?php foreach ($cotizaciones as $cot): ?>
                        <tr>
                            <td>
                                <strong><?= Vista::escapar($cot['taller_nombre']) ?></strong>
                                <?php if ((float) $cot['costo_confeccion_unitario'] === $menor): ?>
                                    <span class="marca-propio">la más baja</span>
                                <?php endif; ?>
                                <?php if ($cot['contacto'] !== null): ?>
                                    <br><span class="meta-inline"><?= Vista::escapar($cot['contacto']) ?></span>
                                <?php endif; ?>
                                <?php if ($cot['observaciones'] !== null): ?>
                                    <br><span class="meta-inline"><?= Vista::escapar($cot['observaciones']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= Vista::pesos((float) $cot['costo_confeccion_unitario']) ?></td>
                            <td class="num ocultar-movil">
                                <?= $cot['dias_entrega'] !== null ? (int) $cot['dias_entrega'] : '—' ?>
                            </td>
                            <td class="ocultar-movil meta">
                                v<?= (int) $cot['version'] ?>
                                · <?= Vista::escapar(substr((string) $cot['creada_en'], 0, 16)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
