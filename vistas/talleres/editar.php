<?php

/**
 * @var array<string, mixed>|null $taller
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

$esNuevo = $taller === null;
$v = static fn (string $campo): string => Vista::escapar((string) ($taller[$campo] ?? ''));

?>
<div class="encabezado-seccion">
    <h1><?= $esNuevo ? 'Nuevo taller' : Vista::escapar($taller['nombre']) ?></h1>
    <a class="volver" href="<?= Vista::url('talleres') ?>">Volver a talleres</a>
</div>

<form class="tarjeta formulario" method="post" action="<?= Vista::url('talleres/guardar') ?>">
    <?= Csrf::campo() ?>
    <?php if (!$esNuevo): ?>
        <input type="hidden" name="id" value="<?= (int) $taller['id'] ?>">
    <?php endif; ?>

    <label>
        <span>Nombre del taller</span>
        <input type="text" name="nombre" required maxlength="140"
               value="<?= $v('nombre') ?>" autocomplete="organization">
    </label>

    <label>
        <span>Ciudad</span>
        <input type="text" name="ciudad" maxlength="80"
               value="<?= $esNuevo ? 'Medellín' : $v('ciudad') ?>"
               autocomplete="address-level2">
    </label>

    <label>
        <span>Persona de contacto <em>opcional</em></span>
        <input type="text" name="contacto" maxlength="160" value="<?= $v('contacto') ?>"
               autocomplete="name">
    </label>

    <label>
        <span>Teléfono o WhatsApp <em>opcional</em></span>
        <input type="text" name="telefono" maxlength="40" value="<?= $v('telefono') ?>"
               inputmode="tel" autocomplete="tel">
    </label>

    <p class="nota">
        Con esto basta. No se pide precio ni especialidad porque eso no lo decide
        una ficha: lo dice la cotización que el taller mande sobre una prenda
        concreta, y esa llega por el enlace de la ficha técnica.
    </p>

    <div class="acciones-formulario">
        <button type="submit" class="boton">
            <?= $esNuevo ? 'Agregar a mi agenda' : 'Guardar cambios' ?>
        </button>
        <a class="enlace-boton" href="<?= Vista::url('talleres') ?>">Cancelar</a>
    </div>
</form>

<?php if (!$esNuevo && (int) $taller['producciones'] > 0): ?>
    <section class="tarjeta">
        <h2>Lo que dice tu histórico</h2>
        <p>
            Le has mandado <strong><?= (int) $taller['producciones'] ?></strong>
            producci<?= (int) $taller['producciones'] === 1 ? 'ón' : 'ones' ?>,
            de las cuales <strong><?= (int) $taller['entregadas'] ?></strong>
            ya <?= (int) $taller['entregadas'] === 1 ? 'está entregada' : 'están entregadas' ?>.
            <?php if ($taller['puntualidad'] !== null): ?>
                <?= Vista::escapar(ucfirst($taller['puntualidad'])) ?>.
            <?php endif; ?>
        </p>
        <p class="nota">
            Por eso no se puede borrar un taller con producciones: si desapareciera,
            tu histórico dejaría de decir dónde se hizo cada una, y la pantalla de
            aprendizaje no podría señalar la causa cuando dos producciones no cuadren.
        </p>
    </section>
<?php endif; ?>
