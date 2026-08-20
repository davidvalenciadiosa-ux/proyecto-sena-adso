<?php

/** @var array<string, mixed> $formulario */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="tarjeta tarjeta-angosta">
    <h1>Entrar</h1>

    <form method="post" action="<?= Vista::url('entrar') ?>">
        <?= Csrf::campo() ?>

        <label for="email">Correo</label>
        <input type="email" id="email" name="email" required autocomplete="username"
               value="<?= Vista::escapar($formulario['email'] ?? '') ?>">

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">

        <button type="submit" class="boton boton-principal">Entrar</button>
    </form>

    <p class="nota">
        ¿Todavía no tienes cuenta?
        <a href="<?= Vista::url('registro') ?>">Crear una</a>
    </p>
</div>
