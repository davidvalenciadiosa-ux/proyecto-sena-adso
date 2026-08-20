<?php

/**
 * @var array<int, array<string, mixed>> $referencias
 * @var array<int, array<string, mixed>> $tiposPrenda
 * @var array{propios: int, estimados: int} $procedencia
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="encabezado-seccion">
    <h1>Mis referencias</h1>
</div>

<?php if ($procedencia['estimados'] > 0): ?>
    <div class="aviso aviso-info">
        <strong><?= (int) $procedencia['estimados'] ?> insumos</strong> todavía usan precios del
        catálogo compartido. Tus costeos funcionan, pero serán estimados hasta que
        pongas los precios que tú pagas.
        <a href="<?= Vista::url('insumos') ?>">Revisar precios</a>
    </div>
<?php endif; ?>

<details class="tarjeta desplegable" <?= $referencias === [] ? 'open' : '' ?>>
    <summary><strong>Crear una referencia nueva</strong></summary>

    <form method="post" action="<?= Vista::url('referencias/crear') ?>" class="rejilla-formulario">
        <?= Csrf::campo() ?>

        <div>
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required maxlength="140"
                   placeholder="Camiseta básica negra">
        </div>

        <div>
            <label for="codigo">Código <span class="pista">opcional</span></label>
            <input type="text" id="codigo" name="codigo" maxlength="40" placeholder="REF-001">
        </div>

        <div>
            <label for="tipo_prenda_id">Tipo de prenda</label>
            <select id="tipo_prenda_id" name="tipo_prenda_id" required>
                <?php foreach ($tiposPrenda as $tipo): ?>
                    <option value="<?= (int) $tipo['id'] ?>">
                        <?= Vista::escapar($tipo['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="alinear-abajo">
            <button type="submit" class="boton boton-principal">Crear</button>
        </div>
    </form>

    <p class="nota">Se crean con las medidas del catálogo. Las ajustas después.</p>
</details>

<?php if ($referencias === []): ?>

    <div class="tarjeta centrado vacio">
        <p>Todavía no tienes referencias.</p>
        <p class="nota">Crea la primera arriba: solo necesitas un nombre y un tipo de prenda.</p>
    </div>

<?php else: ?>

    <div class="lista-tarjetas">
        <?php foreach ($referencias as $referencia): ?>
            <article class="tarjeta fila-referencia">
                <div class="fila-referencia-datos">
                    <h2>
                        <a href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">
                            <?= Vista::escapar($referencia['nombre']) ?>
                        </a>
                    </h2>
                    <p class="meta">
                        <?php if ($referencia['codigo'] !== null): ?>
                            <span class="etiqueta"><?= Vista::escapar($referencia['codigo']) ?></span>
                        <?php endif; ?>
                        <?= Vista::escapar($referencia['tipo_prenda']) ?>
                        · talla base <?= Vista::escapar($referencia['talla_base']) ?>
                        · margen <?= Vista::numero((float) $referencia['margen_objetivo_pct'], 0) ?> %
                    </p>
                    <p class="meta">
                        <?php if ((int) $referencia['unidades'] > 0): ?>
                            Lote de <strong><?= (int) $referencia['unidades'] ?></strong> unidades
                            en <?= (int) $referencia['tallas'] ?> tallas
                        <?php else: ?>
                            <span class="pendiente">Sin curva de tallas definida</span>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="fila-referencia-acciones">
                    <a class="boton boton-pequeno boton-principal-suave"
                       href="<?= Vista::url('referencias/resultados', ['id' => (int) $referencia['id']]) ?>">
                        Resultados
                    </a>
                    <a class="boton boton-pequeno"
                       href="<?= Vista::url('referencias/configurador', ['id' => (int) $referencia['id']]) ?>">
                        Configurar
                    </a>
                    <a class="boton boton-pequeno"
                       href="<?= Vista::url('referencias/editar', ['id' => (int) $referencia['id']]) ?>">
                        Editar
                    </a>
                    <form method="post" action="<?= Vista::url('referencias/eliminar') ?>"
                          onsubmit="return confirm('¿Eliminar esta referencia?');">
                        <?= Csrf::campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $referencia['id'] ?>">
                        <button type="submit" class="boton boton-pequeno boton-peligro">Eliminar</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

<?php endif; ?>
