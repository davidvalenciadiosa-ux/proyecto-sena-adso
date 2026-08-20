<?php

/**
 * @var int    $codigo
 * @var string $mensaje
 */

use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;

?>
<div class="tarjeta tarjeta-angosta centrado">
    <p class="codigo-error"><?= Vista::escapar($codigo) ?></p>
    <p><?= Vista::escapar($mensaje) ?></p>
    <a class="boton" href="<?= Vista::url(Sesion::hayUsuario() ? 'referencias' : 'entrar') ?>">
        Volver
    </a>
</div>
