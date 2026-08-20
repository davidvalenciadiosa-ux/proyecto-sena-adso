<?php

/**
 * Cierre desde el panel. Mismo principio que el enlace directo: un
 * número por tela, precargado, y todo lo demás plegado.
 *
 * @var array<string, mixed>             $produccion
 * @var array<int, array<string, mixed>> $consumos
 * @var string|null                      $error
 * @var array<string, mixed>             $previo
 * @var string                           $csrf
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <div>
        <h1>Cerrar producción</h1>
        <p class="meta">
            <?= Vista::escapar($produccion['referencia_nombre']) ?>
            · <?= (int) $produccion['unidades_planeadas'] ?> unidades
            <?php if ($produccion['fecha_pactada'] !== null): ?>
                · pactado <?= Vista::escapar($produccion['fecha_pactada']) ?>
            <?php endif; ?>
        </p>
    </div>
    <a class="boton boton-pequeno"
       href="<?= Vista::url('referencias/producciones', ['id' => (int) $produccion['referencia_id']]) ?>">Volver</a>
</div>

<?php if ($error !== null): ?>
    <div class="aviso aviso-error"><?= Vista::escapar($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= Vista::url('produccion/registrar') ?>">
    <input type="hidden" name="_csrf" value="<?= Vista::escapar($csrf) ?>">
    <input type="hidden" name="id" value="<?= (int) $produccion['id'] ?>">

    <section class="tarjeta">
        <h2>Metros gastados</h2>
        <p class="nota">Es el único dato que hace falta. Viene con el estimado puesto:
           si acertamos, solo guarda.</p>

        <?php foreach ($consumos as $c): ?>
            <?php $rol = (string) $c['rol']; ?>
            <div class="cierre-tela">
                <label for="m_<?= Vista::escapar($rol) ?>">
                    <?= Vista::escapar($c['insumo_nombre']) ?>
                </label>
                <div class="cierre-campo">
                    <input class="cierre-metros" type="number" step="0.1" min="0.1"
                           inputmode="decimal" required
                           id="m_<?= Vista::escapar($rol) ?>"
                           name="metros[<?= Vista::escapar($rol) ?>]"
                           value="<?= Vista::escapar($previo['metros'][$rol] ?? number_format((float) $c['consumo_estimado_m'], 1, '.', '')) ?>">
                    <span class="cierre-unidad">m</span>
                </div>
                <p class="nota">
                    Estimado <?= Vista::numero((float) $c['consumo_estimado_m'], 1) ?> m
                    <?php if ((float) $c['factor_aplicado'] !== 1.0): ?>
                        · ya venía ajustado
                        <?= (float) $c['factor_aplicado'] > 1 ? '+' : '−' ?><?=
                            Vista::numero(abs((float) $c['factor_aplicado'] - 1) * 100, 1) ?> %
                        con el histórico
                    <?php endif; ?>
                </p>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="boton boton-principal">Registrar y cerrar</button>
    </section>

    <details class="tarjeta desplegable">
        <summary>Añadir detalles (opcional)</summary>

        <div class="rejilla-formulario">
            <div>
                <label for="conf">Unidades buenas</label>
                <input type="number" id="conf" name="unidades_conformes" min="0" step="1"
                       value="<?= Vista::escapar($previo['unidades_conformes'] ?? '') ?>">
            </div>
            <div>
                <label for="def">Con defecto</label>
                <input type="number" id="def" name="unidades_defecto" min="0" step="1"
                       value="<?= Vista::escapar($previo['unidades_defecto'] ?? '') ?>">
            </div>
            <div>
                <label for="fecha">Fecha de entrega <span class="pista">si no fue hoy</span></label>
                <input type="date" id="fecha" name="fecha_entregada"
                       value="<?= Vista::escapar($previo['fecha_entregada'] ?? '') ?>">
            </div>
        </div>

        <label for="notas">Notas</label>
        <input type="text" id="notas" name="notas" maxlength="255"
               value="<?= Vista::escapar($previo['notas'] ?? '') ?>">

        <p class="nota">La puntualidad no se pregunta: TRAZO la calcula comparando la
           fecha pactada con la de entrega.</p>
    </details>
</form>
