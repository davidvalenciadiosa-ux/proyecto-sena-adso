<?php

/**
 * Diseñador público.
 *
 * Regla de esta pantalla: si una palabra necesita explicación, no va.
 * Nada de merma, trazo, tendido, escalado, curva de tallas ni eficiencia
 * de corte. Todo eso ocurre por debajo.
 *
 * @var array<string, mixed>      $catalogo
 * @var array<string, mixed>      $elecciones
 * @var array<string, mixed>|null $inicial
 */

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$pesos = static fn ($v): string => '$' . number_format((float) $v, 0, ',', '.');

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Diseña tu <?= $e(mb_strtolower($catalogo['prenda']['opciones'][$elecciones['prenda']]['nombre'])) ?> y mira cuánto cuesta · MOLDE</title>
<link rel="icon" href="img/MOLDE_Micro.svg" type="image/svg+xml">
<meta name="description" content="Arma la camiseta como la quieres y mira al instante cuánto te costaría mandarla a hacer. Sin cuenta, sin compromiso.">
<link rel="stylesheet" href="css/disenar.css">
</head>
<body>

<header class="cabecera">
    <a class="marca-logo" href="index.php?r=disenar">
        <img src="img/MOLDE_Symbol_Green.svg" alt="" width="26" height="22">
        <span>MOLDE</span>
    </a>
    <a class="acceso" href="index.php?r=entrar">Entrar</a>
</header>

<section class="portada">
    <h1>Arma tu <?= $e(mb_strtolower($catalogo['prenda']['opciones'][$elecciones['prenda']]['nombre'])) ?> y mira cuánto cuesta</h1>
    <p>Mueve lo que quieras. El precio se actualiza solo, calculado sobre la tela
       que se gasta de verdad — no sobre una lista de recargos.</p>
</section>

<main class="taller">

    <!-- =============================================================
         LA PRENDA · el dibujo se rehace con las medidas reales
         ============================================================= -->
    <div class="lienzo">
        <div class="prenda" id="prenda">
            <svg id="dibujo" viewBox="0 0 200 240" role="img"
                 aria-label="Vista previa de la camiseta">
                <path id="cuerpo" fill="#1F5C4A" stroke="#1a1a1a" stroke-width="1.2"
                      stroke-linejoin="round" d=""></path>
                <path id="capucha" fill="none" stroke="#1a1a1a" stroke-width="1.2"
                      stroke-linejoin="round" d="" style="display:none"></path>
                <path id="cuello" fill="none" stroke="#1a1a1a" stroke-width="1.2" d=""></path>
                <path id="pretina" fill="none" stroke="#1a1a1a" stroke-width="1.2" d="" style="display:none"></path>
                <rect id="bolsillo" fill="none" stroke="#1a1a1a" stroke-width="1"
                      rx="1.5" style="display:none"></rect>
                <g id="deco" style="display:none"></g>
            </svg>

            <div class="paleta" id="paleta" role="group" aria-label="Color">
                <button type="button" class="tono" data-color="#1F5C4A" style="--t:#1F5C4A" aria-label="Verde"></button>
                <button type="button" class="tono" data-color="#1a1a1a" style="--t:#1a1a1a" aria-label="Negro"></button>
                <button type="button" class="tono" data-color="#f2efe9" style="--t:#f2efe9" aria-label="Crudo"></button>
                <button type="button" class="tono" data-color="#8c7e6e" style="--t:#8c7e6e" aria-label="Café"></button>
                <button type="button" class="tono" data-color="#7a2f2f" style="--t:#7a2f2f" aria-label="Vino"></button>
                <button type="button" class="tono" data-color="#2c4a7c" style="--t:#2c4a7c" aria-label="Azul"></button>
            </div>

            <p class="medida-viva" id="medidaViva"></p>
        </div>

        <!-- El precio vive pegado al dibujo: es la respuesta a la
             pregunta con la que la persona entró. -->
        <div class="precio" id="precio">
            <p class="precio-rotulo">Te costaría, cada una</p>
            <p class="precio-cifra"><span id="costo">—</span></p>
            <p class="precio-pie">
                <span id="cantidadTxt">50</span> unidades ·
                <strong id="inversion">—</strong> en total
            </p>

            <div class="aviso-salto" id="avisoSalto" hidden></div>

            <!-- La configuracion ya viaja entera en la URL, asi que
                 compartirla no cuesta ni una tabla nueva: se copia la
                 barra de direcciones y ya. Sirve para mandarsela a un
                 taller por WhatsApp o para volver manana. -->
            <button type="button" class="copiar" id="copiar">
                Copiar el enlace de este diseño
            </button>

            <details class="desglose">
                <summary>¿En qué se va?</summary>
                <ul id="desglose"></ul>
                <p class="microcopia">
                    Son precios de referencia del mercado de Medellín, no una
                    cotización. Sirven para saber en qué rango estás.
                </p>
            </details>
        </div>
    </div>

    <!-- =============================================================
         LOS CONTROLES
         ============================================================= -->
    <form class="controles" id="controles" onsubmit="return false">

        <!-- Qué prenda. Va primero porque de ella depende qué preguntas
             existen: un hoodie no tiene grupo «manga» porque siempre es
             de manga larga, y solo se hace en felpa. Cambiar de prenda
             recarga la página entera en vez de recalcular, porque cambia
             el formulario, no solo el número. -->
        <fieldset class="grupo grupo-prenda">
            <legend><?= $e($catalogo['prenda']['titulo']) ?></legend>
            <div class="fichas">
                <?php foreach ($catalogo['prenda']['opciones'] as $clave => $op): ?>
                    <?php $sel = (string) $elecciones['prenda'] === (string) $clave; ?>
                    <a class="ficha<?= $sel ? ' elegida' : '' ?>"
                       href="index.php?r=disenar&amp;prenda=<?= $e($clave) ?>">
                        <span class="ficha-nombre"><?= $e($op['nombre']) ?></span>
                        <span class="ficha-detalle"><?= $e($op['detalle']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <input type="hidden" name="prenda" value="<?= $e($elecciones['prenda']) ?>">

        <?php foreach ($grupos as $grupo => $g): ?>
            <fieldset class="grupo">
                <legend><?= $e($g['titulo']) ?></legend>
                <?php if (!empty($g['ayuda'])): ?>
                    <p class="ayuda"><?= $e($g['ayuda']) ?></p>
                <?php endif; ?>

                <div class="fichas<?= $grupo === 'corte' ? ' fichas-eje' : '' ?>">
                    <?php foreach ($g['opciones'] as $clave => $opcion): ?>
                        <?php $sel = (string) $elecciones[$grupo] === (string) $clave; ?>
                        <label class="ficha<?= $sel ? ' elegida' : '' ?>">
                            <input type="radio" name="<?= $e($grupo) ?>"
                                   value="<?= $e($clave) ?>" <?= $sel ? 'checked' : '' ?>>
                            <span class="ficha-nombre"><?= $e($opcion['nombre']) ?></span>
                            <?php if (!empty($opcion['detalle'])): ?>
                                <span class="ficha-detalle"><?= $e($opcion['detalle']) ?></span>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <?php if ($grupo === 'corte'): ?>
                    <!-- El eje del escalon. Las cuatro fichas de arriba no son
                         categorias: son 48, 52, 56 y 60 cm de ancho de pecho.
                         Puestas sobre una regla se puede dibujar debajo el punto
                         exacto donde cada talla deja de caber en el rollo. Al
                         cambiar de tela las fichas se quedan y las marcas se
                         mueven: eso es lo que ninguna tabla de recargos hace. -->
                    <div class="eje" id="eje" hidden>
                        <p class="eje-titulo">Dónde deja de caber cada talla en el rollo</p>
                        <div class="eje-regla">
                            <div class="eje-linea"></div>
                            <div class="eje-marcas" id="ejeMarcas"></div>
                            <div class="eje-puntos" id="ejePuntos"></div>
                        </div>
                        <p class="eje-pie" id="ejePie"></p>
                    </div>
                <?php endif; ?>
            </fieldset>
        <?php endforeach; ?>

        <fieldset class="grupo">
            <legend>¿Cuántas vas a mandar a hacer?</legend>
            <p class="ayuda">Entre más pidas, menos te cuesta cada una. Míralo aquí abajo.</p>

            <div class="fichas">
                <?php foreach ($catalogo['cantidades'] as $n): ?>
                    <label class="ficha<?= (int) $elecciones['cantidad'] === $n ? ' elegida' : '' ?>">
                        <input type="radio" name="cantidad" value="<?= $n ?>"
                            <?= (int) $elecciones['cantidad'] === $n ? 'checked' : '' ?>>
                        <span class="ficha-nombre"><?= $n ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <!-- La curva de escala, sin llamarla así -->
            <div class="escala" id="escala"></div>
        </fieldset>
    </form>
</main>

<!-- =================================================================
     LO QUE NADIE MÁS LE VA A DECIR
     ================================================================= -->
<section class="remate">
    <div class="remate-caja">
        <h2>Las tallas grandes no cuestan lo mismo</h2>
        <p>
            Una XL lleva más tela que una S. Y hay un punto en que una pieza deja de
            caber dos veces a lo ancho del rollo y el gasto pega un salto — no sube
            un poquito, salta.
        </p>
        <div class="tallas" id="tallas"></div>
        <p class="perdida" id="perdida"></p>
    </div>

    <div class="remate-caja">
        <h2>¿Por qué estos precios y no otros?</h2>
        <p>
            Casi todas las páginas que arman ropa a la medida calculan el precio con
            una lista de recargos: «bolsillo, tanto más». Aquí no hay lista. Cuando
            cambias algo, el sistema vuelve a acomodar las piezas sobre el rollo de
            tela y mide cuántos metros salen.
        </p>
        <p>
            Por eso a veces un cambio pequeño no cuesta nada y otro parecido cuesta
            mucho: depende de si las piezas siguen cabiendo o no.
        </p>
        <p class="microcopia">
            ¿Tienes tu propia marca y tus propios proveedores?
            <a href="index.php?r=entrar">Entra a MOLDE</a> y usa tus precios reales.
        </p>
    </div>
</section>

<footer class="pie">
    MOLDE · Software de costeo para confección · Medellín
</footer>

<script id="datos" type="application/json"><?= json_encode([
    'inicial'    => $inicial,
    'elecciones' => $elecciones,
    'url'        => 'index.php?r=disenar/calcular',
], JSON_UNESCAPED_UNICODE) ?></script>
<script src="js/disenar.js"></script>
</body>
</html>
