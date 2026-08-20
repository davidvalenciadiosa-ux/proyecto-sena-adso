<?php

/**
 * @var array<string, mixed>             $referencia
 * @var array<string, float>             $medidas
 * @var array<string, float>             $medidasBase
 * @var array<int, string>               $roles
 * @var array<int, array<string, mixed>> $escalado
 * @var array<string, int>               $telas
 * @var array<int, float>                $insumosSel
 * @var array<int, array<string, mixed>> $procesos
 * @var array<string, int>               $curva
 * @var array<int, \Trazo\Dominio\InsumoResuelto> $catalogoTelas
 * @var array<int, \Trazo\Dominio\InsumoResuelto> $catalogoInsumos
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Texto;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <div>
        <h1><?= Vista::escapar($referencia['nombre']) ?></h1>
        <p class="meta">
            <?= Vista::escapar($referencia['tipo_prenda']) ?>
            <?php if ($referencia['codigo'] !== null): ?>
                · <span class="etiqueta"><?= Vista::escapar($referencia['codigo']) ?></span>
            <?php endif; ?>
        </p>
    </div>
    <a class="boton boton-pequeno" href="<?= Vista::url('referencias') ?>">Volver</a>
</div>

<form method="post" action="<?= Vista::url('referencias/guardar') ?>">
    <?= Csrf::campo() ?>
    <input type="hidden" name="id" value="<?= (int) $referencia['id'] ?>">

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Datos</h2>

        <div class="rejilla-formulario">
            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required maxlength="140"
                       value="<?= Vista::escapar($referencia['nombre']) ?>">
            </div>

            <div>
                <label for="codigo">Código</label>
                <input type="text" id="codigo" name="codigo" maxlength="40"
                       value="<?= Vista::escapar($referencia['codigo'] ?? '') ?>">
            </div>

            <div>
                <label for="talla_base">Talla base <span class="pista">a la que corresponden las medidas</span></label>
                <select id="talla_base" name="talla_base">
                    <?php foreach ($escalado as $fila): ?>
                        <option value="<?= Vista::escapar($fila['talla']) ?>"
                            <?= $fila['talla'] === $referencia['talla_base'] ? 'selected' : '' ?>>
                            <?= Vista::escapar($fila['talla']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </section>

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Medidas de la talla base</h2>
        <p class="nota">En centímetros, prenda terminada y en plano. Las demás tallas
           se calculan con el escalado del tipo de prenda.</p>

        <div class="rejilla-medidas">
            <?php foreach ($medidasBase as $clave => $porDefecto): ?>
                <div>
                    <label for="m_<?= Vista::escapar($clave) ?>">
                        <?= Vista::escapar(Texto::medida($clave)) ?>
                        <span class="pista">catálogo: <?= Vista::numero($porDefecto, 1) ?></span>
                    </label>
                    <input type="number" step="0.1" min="0.1" inputmode="decimal"
                           id="m_<?= Vista::escapar($clave) ?>"
                           name="medidas[<?= Vista::escapar($clave) ?>]"
                           value="<?= Vista::escapar($medidas[$clave] ?? $porDefecto) ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Telas</h2>
        <p class="nota">Esta prenda usa <?= count($roles) ?>
           <?= count($roles) === 1 ? 'tela' : 'telas' ?>.
           Cada una tiene su propio ancho de rollo y se traza por separado.</p>

        <div class="rejilla-formulario">
            <?php foreach ($roles as $rol): ?>
                <div>
                    <label for="tela_<?= Vista::escapar($rol) ?>">
                        Tela <?= Vista::escapar($rol) ?>
                    </label>
                    <select id="tela_<?= Vista::escapar($rol) ?>"
                            name="telas[<?= Vista::escapar($rol) ?>]">
                        <option value="">— elegir —</option>
                        <?php foreach ($catalogoTelas as $tela): ?>
                            <option value="<?= $tela->id() ?>"
                                <?= ($telas[$rol] ?? 0) === $tela->id() ? 'selected' : '' ?>>
                                <?= Vista::escapar($tela->nombre()) ?>
                                — <?= Vista::pesos($tela->precio()) ?>/<?= Vista::escapar($tela->unidadVenta()) ?>
                                <?= $tela->precioEsEstimado() ? ' (estimado)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Insumos</h2>
        <p class="nota">Marca los que lleva la prenda e indica cuántos por unidad.
           Si lleva dos marquillas, escribe 2: el costeo lo tiene en cuenta.</p>

        <table class="tabla">
            <thead>
                <tr>
                    <th class="col-check"></th>
                    <th>Insumo</th>
                    <th>Precio</th>
                    <th class="col-cantidad">Por prenda</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($catalogoInsumos as $insumo): ?>
                    <?php $activo = isset($insumosSel[$insumo->id()]); ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="insumo_activo[]"
                                   value="<?= $insumo->id() ?>" <?= $activo ? 'checked' : '' ?>>
                        </td>
                        <td>
                            <?= Vista::escapar($insumo->nombre()) ?>
                            <span class="meta-inline"><?= Vista::escapar($insumo->categoria()) ?></span>
                        </td>
                        <td>
                            <?= Vista::pesos($insumo->precio()) ?>
                            <?php if ($insumo->precioEsEstimado()): ?>
                                <span class="marca-estimado" title="Precio del catálogo compartido">estimado</span>
                            <?php else: ?>
                                <span class="marca-propio" title="Precio confirmado por tu marca">tuyo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0.01" inputmode="decimal"
                                   name="insumo_cantidad[<?= $insumo->id() ?>]"
                                   value="<?= Vista::escapar($insumosSel[$insumo->id()] ?? 1) ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Procesos</h2>
        <p class="nota">Lo que cobra el taller por prenda. La especificación aparece
           en la ficha técnica.</p>

        <?php
        // Se muestran los procesos guardados más tres filas vacías, para
        // poder añadir sin necesitar JavaScript.
        $filas = $procesos;
        for ($i = 0; $i < 3; $i++) {
            $filas[] = ['nombre' => '', 'especificacion' => '', 'costo_unitario' => ''];
        }
        ?>

        <table class="tabla">
            <thead>
                <tr>
                    <th>Proceso</th>
                    <th>Especificación</th>
                    <th class="col-cantidad">Costo por prenda</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filas as $i => $proceso): ?>
                    <tr>
                        <td>
                            <input type="text" maxlength="140" placeholder="Confección"
                                   name="procesos[<?= $i ?>][nombre]"
                                   value="<?= Vista::escapar($proceso['nombre']) ?>">
                        </td>
                        <td>
                            <input type="text" maxlength="255" placeholder="Filete 4 hilos, puntada 12/cm"
                                   name="procesos[<?= $i ?>][especificacion]"
                                   value="<?= Vista::escapar($proceso['especificacion'] ?? '') ?>">
                        </td>
                        <td>
                            <input type="number" step="1" min="0" inputmode="numeric"
                                   name="procesos[<?= $i ?>][costo_unitario]"
                                   value="<?= Vista::escapar($proceso['costo_unitario']) ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Curva de tallas</h2>
        <p class="nota">Cuántas unidades de cada talla lleva el lote. El consumo de
           tela se calcula talla por talla, no proporcional.</p>

        <div class="rejilla-curva">
            <?php foreach ($escalado as $fila): ?>
                <?php $talla = (string) $fila['talla']; ?>
                <div>
                    <label for="curva_<?= Vista::escapar($talla) ?>">
                        <?= Vista::escapar($talla) ?>
                        <?= (int) $fila['es_base'] === 1 ? '<span class="pista">base</span>' : '' ?>
                    </label>
                    <input type="number" step="1" min="0" inputmode="numeric"
                           id="curva_<?= Vista::escapar($talla) ?>"
                           name="curva[<?= Vista::escapar($talla) ?>]"
                           value="<?= (int) ($curva[$talla] ?? 0) ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ---------------------------------------------------------------- -->
    <section class="tarjeta">
        <h2>Parámetros de cálculo</h2>

        <div class="rejilla-formulario">
            <div>
                <label for="merma_pct">Merma <span class="pista">% de reserva</span></label>
                <input type="number" step="0.1" min="0" max="100" inputmode="decimal"
                       id="merma_pct" name="merma_pct"
                       value="<?= Vista::escapar($referencia['merma_pct']) ?>">
            </div>

            <div>
                <label for="margen_objetivo_pct">
                    Margen objetivo <span class="pista">% sobre precio de venta</span>
                </label>
                <input type="number" step="0.1" min="0" max="99" inputmode="decimal"
                       id="margen_objetivo_pct" name="margen_objetivo_pct"
                       value="<?= Vista::escapar($referencia['margen_objetivo_pct']) ?>">
            </div>

            <div>
                <label for="eficiencia_corte">
                    Eficiencia de corte <span class="pista">entre 0 y 1</span>
                </label>
                <input type="number" step="0.01" min="0.01" max="1" inputmode="decimal"
                       id="eficiencia_corte" name="eficiencia_corte"
                       value="<?= Vista::escapar($referencia['eficiencia_corte']) ?>">
            </div>
        </div>

        <p class="nota">
            El margen se calcula sobre el precio de venta: con 60 %, de cada $100 que
            entran quedan $60 antes de gastos. No es un recargo sobre el costo.
        </p>
    </section>

    <div class="barra-acciones">
        <button type="submit" class="boton boton-principal">Guardar cambios</button>
    </div>
</form>
