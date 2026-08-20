<?php

/**
 * @var array<int, \Trazo\Dominio\InsumoResuelto> $insumos
 * @var array{propios: int, estimados: int} $procedencia
 */

use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <h1>Insumos y precios</h1>
    <a class="boton boton-pequeno" href="<?= Vista::url('insumos/crear') ?>">Nuevo insumo</a>
</div>

<div class="tarjeta">
    <p>
        El catálogo es compartido y sirve como punto de partida. Cuando corriges un
        precio, ese valor es <strong>solo tuyo</strong>: nadie más lo ve y el catálogo
        no cambia.
    </p>
    <p class="nota">
        Por qué importa: si registras el consumo real de tus producciones pero
        costeas con precios de otro, el histórico deja de medir tu realidad. La
        calibración necesita que el costo y el consumo vengan de la misma fuente.
    </p>

    <p class="resumen-procedencia">
        <span class="marca-propio"><?= (int) $procedencia['propios'] ?> con precio tuyo</span>
        <span class="marca-estimado"><?= (int) $procedencia['estimados'] ?> estimados</span>
    </p>
</div>

<?php
$porCategoria = [];
foreach ($insumos as $insumo) {
    $porCategoria[$insumo->categoria()][] = $insumo;
}
?>

<?php foreach ($porCategoria as $categoria => $grupo): ?>
    <section class="tarjeta">
        <h2><?= Vista::escapar(ucfirst($categoria)) ?></h2>

        <table class="tabla tabla-insumos">
            <thead>
                <tr>
                    <th>Insumo</th>
                    <th>Precio</th>
                    <th class="ocultar-movil">Detalle</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grupo as $insumo): ?>
                    <tr>
                        <td>
                            <strong><?= Vista::escapar($insumo->nombre()) ?></strong>
                            <?php if ($insumo->esDeLaMarca()): ?>
                                <span class="marca-propio">tuyo</span>
                            <?php endif; ?>
                            <span class="meta-inline"><?= Vista::escapar($insumo->proveedor()) ?></span>
                        </td>
                        <td class="nowrap">
                            <?= Vista::pesos($insumo->precio()) ?>
                            <span class="meta-inline">/ <?= Vista::escapar($insumo->unidadVenta()) ?></span>
                            <br>
                            <?php if ($insumo->precioEsEstimado()): ?>
                                <span class="marca-estimado">estimado</span>
                            <?php else: ?>
                                <span class="marca-propio">tu precio</span>
                            <?php endif; ?>
                        </td>
                        <td class="ocultar-movil meta">
                            <?php if ($insumo->esTela()): ?>
                                ancho <?= Vista::numero((float) $insumo->anchoTelaCm(), 0) ?> cm
                                <?php if ($insumo->gramajeGM2() !== null): ?>
                                    · <?= Vista::numero((float) $insumo->gramajeGM2(), 0) ?> g/m²
                                <?php endif; ?>
                                <?php if ($insumo->composicion() !== null): ?>
                                    <br><?= Vista::escapar($insumo->composicion()) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= Vista::escapar(str_replace('_', ' ', $insumo->tipoCobro())) ?>
                                <?php if ($insumo->minimoCompra() !== null): ?>
                                    · mínimo <?= (int) $insumo->minimoCompra() ?>
                                <?php endif; ?>
                                <?php if ($insumo->costoMontaje() !== null): ?>
                                    · montaje <?= Vista::pesos((float) $insumo->costoMontaje()) ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap">
                            <a class="boton boton-pequeno"
                               href="<?= Vista::url('insumos/precio', ['id' => $insumo->id()]) ?>">
                                <?= $insumo->precioEsEstimado() ? 'Poner mi precio' : 'Editar' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endforeach; ?>
