<?php

/** @var \Trazo\Dominio\InsumoResuelto $insumo */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

/** Valor a mostrar en el campo: solo si la marca lo sobrescribió. */
$propio = static fn (string $campo): string => $insumo->esPropio($campo)
    ? (string) $insumo->valor($campo)
    : '';

?>
<div class="encabezado-seccion">
    <div>
        <h1>Tu precio</h1>
        <p class="meta"><?= Vista::escapar($insumo->nombre()) ?></p>
    </div>
    <a class="boton boton-pequeno" href="<?= Vista::url('insumos') ?>">Volver</a>
</div>

<div class="tarjeta tarjeta-angosta">
    <p class="nota">
        Lo que dejes <strong>vacío</strong> se sigue tomando del catálogo compartido.
        Solo tienes que llenar lo que realmente conoces — normalmente, el precio.
    </p>

    <form method="post" action="<?= Vista::url('insumos/precio') ?>">
        <?= Csrf::campo() ?>
        <input type="hidden" name="id" value="<?= $insumo->id() ?>">

        <label for="precio">
            Precio
            <span class="pista">catálogo: <?= Vista::pesos((float) $insumo->valor('precio')) ?></span>
        </label>
        <input type="number" step="1" min="1" inputmode="numeric" id="precio" name="precio"
               placeholder="heredar del catálogo"
               value="<?= Vista::escapar($propio('precio')) ?>">

        <label for="unidad_venta">Unidad de venta</label>
        <select id="unidad_venta" name="unidad_venta">
            <option value="">heredar (<?= Vista::escapar($insumo->unidadVenta()) ?>)</option>
            <?php foreach (['metro', 'kilo', 'unidad', 'lote'] as $unidad): ?>
                <option value="<?= $unidad ?>" <?= $propio('unidad_venta') === $unidad ? 'selected' : '' ?>>
                    <?= $unidad ?>
                </option>
            <?php endforeach; ?>
        </select>

        <?php if ($insumo->esTela()): ?>
            <label for="ancho_tela_cm">
                Ancho de rollo en cm
                <span class="pista">catálogo: <?= Vista::numero((float) $insumo->valor('ancho_tela_cm'), 0) ?></span>
            </label>
            <input type="number" step="0.5" min="10" inputmode="decimal"
                   id="ancho_tela_cm" name="ancho_tela_cm"
                   placeholder="heredar del catálogo"
                   value="<?= Vista::escapar($propio('ancho_tela_cm')) ?>">

            <label for="gramaje_g_m2">
                Gramaje en g/m²
                <span class="pista">necesario si se vende por kilo</span>
            </label>
            <input type="number" step="1" min="1" inputmode="numeric"
                   id="gramaje_g_m2" name="gramaje_g_m2"
                   placeholder="heredar del catálogo"
                   value="<?= Vista::escapar($propio('gramaje_g_m2')) ?>">
        <?php endif; ?>

        <?php if ($insumo->tipoCobro() === 'por_unidad_con_minimo'): ?>
            <label for="minimo_compra">
                Mínimo de compra
                <span class="pista">catálogo: <?= (int) $insumo->valor('minimo_compra') ?></span>
            </label>
            <input type="number" step="1" min="1" inputmode="numeric"
                   id="minimo_compra" name="minimo_compra"
                   placeholder="heredar del catálogo"
                   value="<?= Vista::escapar($propio('minimo_compra')) ?>">
        <?php endif; ?>

        <?php if ($insumo->tipoCobro() === 'montaje_mas_unidad'): ?>
            <label for="costo_montaje">
                Costo de montaje
                <span class="pista">catálogo: <?= Vista::pesos((float) $insumo->valor('costo_montaje')) ?></span>
            </label>
            <input type="number" step="1" min="0" inputmode="numeric"
                   id="costo_montaje" name="costo_montaje"
                   placeholder="heredar del catálogo"
                   value="<?= Vista::escapar($propio('costo_montaje')) ?>">
        <?php endif; ?>

        <label for="proveedor_propio">
            A quién se lo compras <span class="pista">opcional</span>
        </label>
        <input type="text" id="proveedor_propio" name="proveedor_propio" maxlength="140"
               placeholder="<?= Vista::escapar($insumo->proveedor()) ?>"
               value="<?= Vista::escapar($insumo->esPropio('precio') ? ($insumo->valor('proveedor_propio') ?? '') : '') ?>">

        <label for="notas">Notas <span class="pista">opcional</span></label>
        <input type="text" id="notas" name="notas" maxlength="255"
               placeholder="Precio negociado a 30 días"
               value="<?= Vista::escapar($insumo->notas() ?? '') ?>">

        <button type="submit" class="boton boton-principal">Guardar mi precio</button>
    </form>

    <?php if (!$insumo->precioEsEstimado() && !$insumo->esDeLaMarca()): ?>
        <form method="post" action="<?= Vista::url('insumos/precio') ?>" class="separado"
              onsubmit="return confirm('¿Volver a usar los valores del catálogo?');">
            <?= Csrf::campo() ?>
            <input type="hidden" name="id" value="<?= $insumo->id() ?>">
            <input type="hidden" name="accion" value="heredar">
            <button type="submit" class="enlace-boton">Descartar mis valores y heredar del catálogo</button>
        </form>
    <?php endif; ?>
</div>
