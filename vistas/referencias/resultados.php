<?php

/**
 * @var array<string, mixed>                  $referencia
 * @var \Trazo\Servicio\ContextoReferencia    $contexto
 * @var \Trazo\Motor\ResultadoCosto|null      $costeo
 * @var array<int, \Trazo\Motor\PuntoEscala>  $curva
 * @var bool                                  $extendida
 * @var string|null                           $error
 */

use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <div>
        <h1><?= Vista::escapar($referencia['nombre']) ?></h1>
        <p class="meta">
            Resultados
            <?php if ($referencia['codigo'] !== null): ?>
                · <span class="etiqueta"><?= Vista::escapar($referencia['codigo']) ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="fila-referencia-acciones">
        <a class="boton boton-pequeno boton-principal-suave"
           href="<?= Vista::url('referencias/fichas', ['id' => (int) $referencia['id']]) ?>">Ficha técnica</a>
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/producciones', ['id' => (int) $referencia['id']]) ?>">Producciones</a>
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/configurador', ['id' => (int) $referencia['id']]) ?>">Configurador</a>
        <a class="boton boton-pequeno"
           href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Editar</a>
    </div>
</div>

<?php if ($error !== null): ?>

    <div class="aviso aviso-aviso">
        <?= Vista::escapar($error) ?>
        <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Completar la referencia</a>
    </div>

<?php else: ?>

    <?php if ($contexto->curvaVacia): ?>
        <div class="aviso aviso-info">
            Sin curva de tallas definida, esto es el costo de
            <strong>una unidad</strong> de la talla <?= Vista::escapar($referencia['talla_base']) ?>.
            <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">Definir el lote</a>
        </div>
    <?php endif; ?>

    <!-- ================================================================
         RESUMEN
         ================================================================ -->
    <div class="panel-consumo">
        <div class="consumo-telas">
            <div class="consumo-tela">
                <p class="consumo-rol">Costo por prenda</p>
                <p class="consumo-cifra"><?= Vista::pesos($costeo->costoPromedioPonderado) ?></p>
                <p class="consumo-detalle">promedio ponderado de <?= $costeo->unidadesTotales ?> unidades</p>
            </div>
            <div class="consumo-tela">
                <p class="consumo-rol">Precio sugerido</p>
                <p class="consumo-cifra-secundaria"><?= Vista::pesos($costeo->precioSugeridoPromedio) ?></p>
                <p class="consumo-detalle">margen <?= Vista::numero($costeo->margenObjetivoPct, 0) ?> % sobre el precio</p>
            </div>
        </div>
        <div class="consumo-costo">
            <p class="consumo-rol">Inversión del lote</p>
            <p class="consumo-cifra-secundaria"><?= Vista::pesos($costeo->inversionTotal) ?></p>
            <p class="consumo-detalle">
                <?php foreach ($costeo->metrosPorRol as $rol => $metros): ?>
                    <?= Vista::numero($metros, 1) ?> m de <?= Vista::escapar($rol) ?>
                    <?php if (isset($costeo->kilosPorRol[$rol])): ?>
                        (<?= Vista::numero($costeo->kilosPorRol[$rol], 1) ?> kg)
                    <?php endif; ?>
                    <br>
                <?php endforeach; ?>
            </p>
        </div>
    </div>

    <!-- ================================================================
         CURVA DE ESCALA · VA PRIMERO
         Es lo único de la pantalla que le enseña algo nuevo a alguien
         que ya cree saber cuánto cuesta su prenda. El desglose por talla
         confirma; esto revela.
         ================================================================ -->
    <section class="tarjeta">
        <h2>Cuánto costaría producir más</h2>
        <p class="nota">
            Los costos fijos —el montaje del estampado, los mínimos de compra, el hilo
            del lote— se reparten entre todas las prendas. Cuantas más produces, menos
            carga cada una.
        </p>

        <?php
        $referenciaPunto = $curva[0];
        foreach ($curva as $p) {
            if ($p->esLoteActual) {
                $referenciaPunto = $p;
            }
        }
        $costoMayor = max(array_map(static fn ($p): float => $p->costoUnitario, $curva));
        ?>

        <div class="curva">
            <?php foreach ($curva as $punto): ?>
                <?php
                $variacion = $punto->variacionFrenteA($referenciaPunto);
                $ancho     = $costoMayor > 0 ? ($punto->costoUnitario / $costoMayor) * 100 : 0;
                ?>
                <div class="curva-fila<?= $punto->esLoteActual ? ' curva-actual' : '' ?>">
                    <div class="curva-unidades">
                        <?= $punto->unidades ?> und
                        <?php if ($punto->esLoteActual): ?>
                            <span class="curva-marca">tu lote</span>
                        <?php endif; ?>
                    </div>
                    <div class="curva-barra">
                        <div class="curva-relleno" style="width: <?= number_format($ancho, 2, '.', '') ?>%"></div>
                        <span class="curva-cifra"><?= Vista::pesos($punto->costoUnitario) ?></span>
                    </div>
                    <div class="curva-delta">
                        <?php if (!$punto->esLoteActual): ?>
                            <span class="<?= $variacion < 0 ? 'delta-baja' : 'delta-sube' ?>">
                                <?= $variacion < 0 ? '−' : '+' ?><?= Vista::numero(abs($variacion) * 100, 1) ?> %
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php
        // El ahorro que sí puede tomar: el siguiente escalón realista.
        $siguiente = null;
        foreach ($curva as $p) {
            if ($p->unidades > $referenciaPunto->unidades && $siguiente === null) {
                $siguiente = $p;
            }
        }
        ?>

        <?php if ($siguiente !== null): ?>
            <p class="conclusion">
                Pasando de <?= $referenciaPunto->unidades ?> a <?= $siguiente->unidades ?> unidades,
                cada prenda te costaría
                <strong><?= Vista::pesos($referenciaPunto->costoUnitario - $siguiente->costoUnitario) ?> menos</strong>
                — <?= Vista::numero(abs($siguiente->variacionFrenteA($referenciaPunto)) * 100, 1) ?> % de ahorro
                sobre el costo actual.
            </p>
        <?php endif; ?>

        <p class="nota">
            <?php if (!$extendida): ?>
                La curva llega hasta el triple de tu lote actual.
                <a href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id'], 'extender' => 1]) ?>">
                    Ver hasta 10 veces
                </a>
            <?php else: ?>
                <a href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id']]) ?>">
                    Volver a la escala cercana
                </a>
            <?php endif; ?>
        </p>
    </section>

    <!-- ================================================================
         DESGLOSE POR TALLA
         ================================================================ -->
    <section class="tarjeta">
        <h2>Costo por talla</h2>
        <p class="nota">
            La diferencia sale de la tela: una XL lleva más que una S, y en algunas
            tallas las piezas dejan de caber otra vez a lo ancho del rollo.
        </p>

        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <!-- En celular se ocultan «Tela» y «Precio». La columna que
                         no se puede sacrificar es la comparación contra la talla
                         más barata: que la M cueste $24.836 no dice nada; que
                         cueste $5.944 más que la S lo dice todo. -->
                    <tr>
                        <th>Talla</th>
                        <th>Und</th>
                        <th class="num ocultar-movil">Tela</th>
                        <th class="num">Costo</th>
                        <th class="num">vs <?= Vista::escapar($costeo->tallaMasBarata()) ?></th>
                        <th class="num ocultar-movil">Precio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($costeo->tallas as $talla => $fila): ?>
                        <?php $sobrecosto = $costeo->sobrecostoDe((string) $talla); ?>
                        <tr>
                            <td><strong><?= Vista::escapar($talla) ?></strong></td>
                            <td><?= $fila->cantidad ?></td>
                            <td class="num ocultar-movil"><?= Vista::pesos($fila->costoTelaUnitario) ?></td>
                            <td class="num"><?= Vista::pesos($fila->costoUnitario) ?></td>
                            <td class="num">
                                <?php if ($sobrecosto < 1): ?>
                                    <span class="delta-neutro">base</span>
                                <?php else: ?>
                                    <span class="delta-sube">+<?= Vista::pesos($sobrecosto) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="num ocultar-movil"><?= Vista::pesos($fila->precioSugerido) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php $perdida = $costeo->perdidaPorPrecioUnico(); ?>
        <?php if ($perdida >= 1): ?>
            <p class="conclusion conclusion-alerta">
                Si vendes todas las tallas al mismo precio calculado sobre la
                <?= Vista::escapar($costeo->tallaMasBarata()) ?>, este lote deja de ganar
                <strong><?= Vista::pesos($perdida) ?></strong>.
                Es la diferencia de tela que las tallas grandes consumen y que nadie cobra.
            </p>
        <?php endif; ?>
    </section>

    <!-- ================================================================
         DESGLOSE DE INSUMOS
         ================================================================ -->
    <section class="tarjeta">
        <h2>En qué se va la plata</h2>

        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Concepto</th>
                        <th class="num">Por prenda</th>
                        <th class="num ocultar-movil">Lote</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($costeo->insumos as $insumo): ?>
                        <tr>
                            <td>
                                <?= Vista::escapar($insumo->nombre) ?>
                                <?php if ($insumo->precioEsEstimado): ?>
                                    <span class="marca-estimado">estimado</span>
                                <?php endif; ?>
                                <?php if ($insumo->hayDesperdicioPorMinimo): ?>
                                    <span class="marca-alerta">mínimo de compra</span>
                                <?php endif; ?>
                                <br>
                                <span class="meta-inline"><?= Vista::escapar($insumo->explicacion) ?></span>
                            </td>
                            <td class="num"><?= Vista::pesos($insumo->costoUnitario) ?></td>
                            <td class="num ocultar-movil"><?= Vista::pesos($insumo->costoLote) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php foreach ($costeo->procesos as $proceso): ?>
                        <tr>
                            <td>
                                <?= Vista::escapar($proceso->nombre) ?>
                                <?php if ($proceso->especificacion !== null): ?>
                                    <br><span class="meta-inline"><?= Vista::escapar($proceso->especificacion) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= Vista::pesos($proceso->costoUnitario) ?></td>
                            <td class="num ocultar-movil">
                                <?= Vista::pesos($proceso->costoUnitario * $costeo->unidadesTotales) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($costeo->tienePreciosEstimados()): ?>
            <p class="conclusion">
                El <strong><?= Vista::numero($costeo->proporcionEstimada() * 100, 1) ?> %</strong>
                de este costo usa precios del catálogo compartido que tu marca todavía no
                ha confirmado.
                <a href="<?= Vista::url('insumos') ?>">Poner tus precios</a>
            </p>
        <?php endif; ?>
    </section>

<?php endif; ?>
