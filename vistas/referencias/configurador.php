<?php

/**
 * @var array<string, mixed>                       $referencia
 * @var \Trazo\Servicio\ContextoReferencia         $contexto
 * @var bool                                       $faltanTelas
 * @var array<int, array<string, mixed>>           $controles
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Texto;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <div>
        <h1><?= Vista::escapar($referencia['nombre']) ?></h1>
        <p class="meta">
            Configurador ·
            <?php foreach ($contexto->roles() as $rol): ?>
                <?= Vista::escapar($contexto->nombreTela($rol)) ?>
                <?php if ($contexto->anchoTela($rol) !== null): ?>
                    (<?= Vista::numero((float) $contexto->anchoTela($rol), 0) ?> cm)
                <?php endif; ?>
            <?php endforeach; ?>
        </p>
    </div>
    <div class="fila-referencia-acciones">
        <a class="boton boton-pequeno boton-principal-suave"
           href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id']]) ?>">Resultados</a>
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Editar datos</a>
    </div>
</div>

<?php if ($faltanTelas): ?>

    <div class="aviso aviso-aviso">
        Esta referencia todavía no tiene todas sus telas elegidas. Sin el ancho de
        rollo no se puede calcular el trazo.
        <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">
            Elegir telas
        </a>
    </div>

<?php else: ?>

    <?php if ($contexto->curvaVacia): ?>
        <div class="aviso aviso-info">
            Todavía no has definido la curva de tallas, así que se está calculando
            <strong>una unidad de la talla <?= Vista::escapar($referencia['talla_base']) ?></strong>.
            <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">
                Definir el lote
            </a>
        </div>
    <?php endif; ?>

    <!-- ================================================================
         PANEL DE CONSUMO
         Es lo que cambia al instante. Va arriba y en grande porque es la
         causa; el costo es la consecuencia y viene después.
         ================================================================ -->
    <div class="panel-consumo" id="panel-consumo" data-estado="listo">
        <div class="consumo-telas" id="consumo-telas">
            <?php foreach ($contexto->roles() as $rol): ?>
                <div class="consumo-tela" data-rol="<?= Vista::escapar($rol) ?>">
                    <p class="consumo-rol"><?= Vista::escapar($rol) ?></p>
                    <p class="consumo-cifra"><span data-campo="metros">—</span><span class="unidad"> m</span></p>
                    <p class="consumo-detalle">
                        <span data-campo="por_unidad">—</span> m por prenda
                    </p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="consumo-costo" id="consumo-costo">
            <p class="consumo-rol">Costo por prenda</p>
            <p class="consumo-cifra-secundaria"><span data-campo="costo">—</span></p>
            <p class="consumo-detalle">
                precio sugerido <span data-campo="precio">—</span>
                · <span data-campo="unidades">—</span> unidades
            </p>
        </div>
    </div>

    <!-- ================================================================
         CONTROLES
         ================================================================ -->
    <section class="tarjeta">
        <h2>Medidas</h2>
        <p class="nota">
            Mueve un control y mira los metros de arriba. Las marcas del riel son
            los puntos donde una pieza deja de caber otra vez a lo ancho del rollo:
            cruzar una de esas marcas no encarece un poco, dispara el consumo.
        </p>

        <?php foreach ($controles as $indice => $control): ?>
            <div class="control-medida" data-medida="<?= Vista::escapar($control['medida']) ?>">
                <div class="control-cabecera">
                    <label for="c<?= $indice ?>"><?= Vista::escapar(Texto::medida($control['medida'])) ?></label>
                    <div class="control-valor">
                        <input type="number" id="c<?= $indice ?>_num"
                               class="entrada-numero"
                               step="<?= $control['paso'] ?>"
                               min="<?= $control['min'] ?>"
                               max="<?= $control['max'] ?>"
                               value="<?= $control['valor'] ?>"
                               inputmode="decimal"
                               data-rol-control="numero">
                        <span class="unidad">cm</span>
                    </div>
                </div>

                <div class="riel">
                    <?php if ($control['marcas'] !== []): ?>
                        <div class="riel-marcas">
                            <?php foreach ($control['marcas'] as $marca): ?>
                                <div class="marca-umbral<?= $marca['con_etiqueta'] ? '' : ' marca-muda' ?>"
                                     style="left: <?= number_format((float) $marca['posicion'], 4, '.', '') ?>%"
                                     title="<?= Vista::escapar(sprintf(
                                         'Pasando de %s cm, %s de la talla %s deja de caber %d veces por fila y solo cabe %d',
                                         Vista::numero((float) $marca['valor'], 1),
                                         Texto::lista($marca['piezas']),
                                         Texto::lista($marca['tallas']),
                                         (int) $marca['de'],
                                         (int) $marca['a']
                                     )) ?>">
                                    <?php if ($marca['con_etiqueta']): ?>
                                        <span class="marca-etiqueta"><?= (int) $marca['de'] ?>→<?= (int) $marca['a'] ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <input type="range" id="c<?= $indice ?>"
                           step="<?= $control['paso'] ?>"
                           min="<?= $control['min'] ?>"
                           max="<?= $control['max'] ?>"
                           value="<?= $control['valor'] ?>"
                           data-rol-control="rango">
                </div>

                <div class="riel-limites">
                    <span><?= Vista::numero((float) $control['min'], 1) ?></span>
                    <span><?= Vista::numero((float) $control['max'], 1) ?></span>
                </div>

                <?php if ($control['marcas'] !== []): ?>
                    <p class="riel-aviso" data-campo="cercania"></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="acciones-configurador">
            <button type="button" class="boton" id="restablecer">Volver a las medidas guardadas</button>
        </div>
    </section>

    <!-- ================================================================
         DETALLE POR TALLA
         ================================================================ -->
    <section class="tarjeta">
        <h2>Por talla</h2>
        <div class="tabla-envoltura">
            <table class="tabla" id="tabla-tallas">
                <thead>
                    <tr>
                        <th>Talla</th>
                        <th>Unidades</th>
                        <?php foreach ($contexto->roles() as $rol): ?>
                            <th><?= Vista::escapar($rol) ?> · m/prenda</th>
                        <?php endforeach; ?>
                        <th>Costo</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <p class="nota" id="nota-estimados"></p>
    </section>

    <script id="datos-configurador" type="application/json">
        <?= json_encode([
            'referenciaId' => (int) $referencia['id'],
            'token'        => Csrf::token(),
            'urlConsumo'   => Vista::url('api/consumo'),
            'urlCosto'     => Vista::url('api/costo'),
            'roles'        => $contexto->roles(),
            'controles'    => array_map(
                static fn (array $c): array => [
                    'medida' => $c['medida'],
                    'valor'  => (float) $c['valor'],
                    'min'    => (float) $c['min'],
                    'max'    => (float) $c['max'],
                    'marcas' => $c['marcas'],
                ],
                $controles
            ),
        ], JSON_UNESCAPED_UNICODE) ?>
    </script>
    <script src="js/configurador.js"></script>

<?php endif; ?>
