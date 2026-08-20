<?php

/**
 * @var array<int, array<string, mixed>> $proveedores
 * @var array<string, mixed>             $formulario
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

$v = static fn (string $campo, string $porDefecto = ''): string
    => Vista::escapar($formulario[$campo] ?? $porDefecto);

?>
<div class="encabezado-seccion">
    <h1>Nuevo insumo</h1>
    <a class="boton boton-pequeno" href="<?= Vista::url('insumos') ?>">Volver</a>
</div>

<div class="tarjeta tarjeta-angosta">
    <p class="nota">Para un proveedor o material que el catálogo compartido no tiene.
       Solo tu marca lo verá.</p>

    <form method="post" action="<?= Vista::url('insumos/crear') ?>">
        <?= Csrf::campo() ?>

        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" required maxlength="160"
               value="<?= $v('nombre') ?>">

        <label for="proveedor_id">Proveedor</label>
        <select id="proveedor_id" name="proveedor_id" required>
            <option value="">— elegir —</option>
            <?php foreach ($proveedores as $proveedor): ?>
                <option value="<?= (int) $proveedor['id'] ?>"
                    <?= (string) ($formulario['proveedor_id'] ?? '') === (string) $proveedor['id'] ? 'selected' : '' ?>>
                    <?= Vista::escapar($proveedor['nombre']) ?>
                    (<?= Vista::escapar($proveedor['ciudad']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="categoria">Categoría</label>
        <select id="categoria" name="categoria">
            <?php foreach (['tela', 'marquilla', 'estampado', 'bordado', 'empaque', 'hilo', 'otro'] as $c): ?>
                <option value="<?= $c ?>" <?= ($formulario['categoria'] ?? '') === $c ? 'selected' : '' ?>>
                    <?= ucfirst($c) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="tipo_cobro">Cómo se cobra</label>
        <select id="tipo_cobro" name="tipo_cobro">
            <option value="por_metro">Por metro consumido</option>
            <option value="por_unidad">Por unidad</option>
            <option value="por_unidad_con_minimo">Por unidad, con mínimo de compra</option>
            <option value="montaje_mas_unidad">Montaje una vez + por unidad</option>
            <option value="por_lote">Una sola vez por lote</option>
        </select>

        <label for="precio">Precio</label>
        <input type="number" step="1" min="1" inputmode="numeric" id="precio" name="precio"
               required value="<?= $v('precio') ?>">

        <label for="unidad_venta">Unidad de venta</label>
        <select id="unidad_venta" name="unidad_venta">
            <option value="unidad">unidad</option>
            <option value="metro">metro</option>
            <option value="kilo">kilo</option>
            <option value="lote">lote</option>
        </select>

        <fieldset>
            <legend>Solo si es tela</legend>

            <label for="ancho_tela_cm">Ancho de rollo en cm</label>
            <input type="number" step="0.5" min="10" inputmode="decimal"
                   id="ancho_tela_cm" name="ancho_tela_cm" value="<?= $v('ancho_tela_cm') ?>">

            <label for="tipo_ancho">Presentación</label>
            <select id="tipo_ancho" name="tipo_ancho">
                <option value="">—</option>
                <option value="abierta">abierta</option>
                <option value="tubular">tubular</option>
            </select>

            <label for="gramaje_g_m2">Gramaje en g/m² <span class="pista">obligatorio si se vende por kilo</span></label>
            <input type="number" step="1" min="1" inputmode="numeric"
                   id="gramaje_g_m2" name="gramaje_g_m2" value="<?= $v('gramaje_g_m2') ?>">

            <label for="composicion">Composición</label>
            <input type="text" id="composicion" name="composicion" maxlength="160"
                   placeholder="100% algodón peinado 30/1" value="<?= $v('composicion') ?>">
        </fieldset>

        <fieldset>
            <legend>Solo si aplica</legend>

            <label for="minimo_compra">Mínimo de compra</label>
            <input type="number" step="1" min="1" inputmode="numeric"
                   id="minimo_compra" name="minimo_compra" value="<?= $v('minimo_compra') ?>">

            <label for="costo_montaje">Costo de montaje</label>
            <input type="number" step="1" min="0" inputmode="numeric"
                   id="costo_montaje" name="costo_montaje" value="<?= $v('costo_montaje') ?>">
        </fieldset>

        <button type="submit" class="boton boton-principal">Crear insumo</button>
    </form>
</div>
