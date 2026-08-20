<?php

/**
 * Plantilla general. Recibe $contenido, $titulo y $mensajes desde Vista.
 *
 * @var string $contenido
 * @var string $titulo
 * @var array<int, array{texto: string, tipo: string}> $mensajes
 */

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- Mobile-first: la mayoría de usuarias entran desde el celular -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Vista::escapar($titulo) ?></title>
    <link rel="stylesheet" href="css/app.css">
    <link rel="icon" href="img/MOLDE_Micro.svg" type="image/svg+xml">
</head>
<body>

<header class="barra">
    <a class="marca-logo" href="<?= Vista::url('referencias') ?>">
        <img src="img/MOLDE_Symbol_Green.svg" alt="" width="26" height="22">
        <span>MOLDE</span>
    </a>

    <?php if (Sesion::hayUsuario()): ?>
        <!-- Navegacion por intencion, no por tabla: lo que la persona
             quiere hacer, en el orden en que lo hace. -->
        <nav class="nav">
            <a href="<?= Vista::url('panel') ?>">Inicio</a>
            <a href="<?= Vista::url('referencias') ?>">Prendas</a>
            <a href="<?= Vista::url('insumos') ?>">Precios</a>
            <a href="<?= Vista::url('talleres') ?>">Talleres</a>
            <a href="<?= Vista::url('producciones') ?>">Producciones</a>
        </nav>
        <form method="post" action="<?= Vista::url('salir') ?>" class="nav-salir">
            <?= Csrf::campo() ?>
            <button type="submit" class="enlace-boton"><?= Vista::escapar(Sesion::nombre()) ?> · Salir</button>
        </form>
    <?php endif; ?>
</header>

<main class="contenedor">

    <?php foreach ($mensajes as $mensaje): ?>
        <div class="aviso aviso-<?= Vista::escapar($mensaje['tipo']) ?>">
            <?= Vista::escapar($mensaje['texto']) ?>
        </div>
    <?php endforeach; ?>

    <?= $contenido ?>

</main>

<footer class="pie">
    MOLDE · Software de costeo para confección
</footer>

</body>
</html>
