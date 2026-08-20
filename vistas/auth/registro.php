<?php

/** @var array<string, mixed> $formulario */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Vista;

?>
<div class="tarjeta tarjeta-angosta">
    <h1>Crear cuenta</h1>
    <p class="nota">Tu marca empieza con el catálogo de insumos compartido. Después
       corriges los precios que sí conoces.</p>

    <form method="post" action="<?= Vista::url('registro') ?>">
        <?= Csrf::campo() ?>

        <label for="nombre">Tu nombre</label>
        <input type="text" id="nombre" name="nombre" required maxlength="120"
               value="<?= Vista::escapar($formulario['nombre'] ?? '') ?>">

        <label for="marca">Nombre de tu marca</label>
        <input type="text" id="marca" name="marca" required maxlength="120"
               value="<?= Vista::escapar($formulario['marca'] ?? '') ?>">

        <label for="email">Correo</label>
        <input type="email" id="email" name="email" required autocomplete="username"
               value="<?= Vista::escapar($formulario['email'] ?? '') ?>">

        <label for="password">Contraseña <span class="pista">mínimo 8 caracteres</span></label>
        <input type="password" id="password" name="password" required minlength="8"
               autocomplete="new-password">

        <label for="password2">Repite la contraseña</label>
        <input type="password" id="password2" name="password2" required minlength="8"
               autocomplete="new-password">

        <button type="submit" class="boton boton-principal">Crear cuenta</button>
    </form>

    <p class="nota">
        ¿Ya tienes cuenta? <a href="<?= Vista::url('entrar') ?>">Entrar</a>
    </p>
</div>
