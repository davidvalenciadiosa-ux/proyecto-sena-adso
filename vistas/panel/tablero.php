<?php

/**
 * @var array<int, array<string, mixed>> $vencidas
 * @var array<int, array<string, mixed>> $abiertas
 * @var int $cerradas
 * @var array<int, array<string, mixed>> $referencias
 * @var array<int, array<string, mixed>> $talleres
 * @var array{propios: int, estimados: int} $procedencia
 * @var string $nombre
 */

use Trazo\Nucleo\Vista;

$prestado = $procedencia['propios'] + $procedencia['estimados'];
$pctPropio = $prestado > 0 ? (int) round($procedencia['propios'] * 100 / $prestado) : 0;

?>
<div class="encabezado-seccion">
    <h1>Hola, <?= Vista::escapar($nombre) ?></h1>
    <a class="boton boton-pequeno" href="<?= Vista::url('referencias/crear') ?>">Nueva referencia</a>
</div>

<?php if ($vencidas !== []): ?>
    <!-- Lo primero es lo único que caduca. Cada producción vencida es un
         dato de consumo real que no ha entrado, y sin ese dato la
         calibración no existe. -->
    <section class="tarjeta tarjeta-urgente">
        <h2>
            <?= count($vencidas) === 1
                ? 'Una producción ya debería estar entregada'
                : count($vencidas) . ' producciones ya deberían estar entregadas' ?>
        </h2>
        <p>
            Manda el enlace de cierre y pide que escriban cuántos metros gastaron.
            Es un número por tela y nada más. Sin ese dato, MOLDE sigue estimando
            desde la geometría y nunca aprende cómo produces de verdad.
        </p>

        <ul class="lista-simple">
            <?php foreach ($vencidas as $p): ?>
                <li>
                    <strong><?= Vista::escapar($p['referencia_nombre']) ?></strong>
                    <span class="meta">
                        <?= (int) $p['unidades_planeadas'] ?> unidades ·
                        pactada para el <?= Vista::escapar((string) $p['fecha_pactada']) ?>
                        <?php if (!empty($p['taller_nombre'])): ?>
                            · <?= Vista::escapar((string) $p['taller_nombre']) ?>
                        <?php endif; ?>
                    </span>
                    <a href="<?= Vista::url('produccion/cierre', ['t' => $p['token_cierre']]) ?>">
                        Abrir el cierre
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<div class="rejilla-panel">

    <section class="tarjeta">
        <h2>Tus prendas</h2>
        <p class="cifra-panel"><?= count($referencias) ?></p>
        <p class="meta">
            <?= count($referencias) === 1 ? 'referencia guardada' : 'referencias guardadas' ?>
        </p>
        <a href="<?= Vista::url('referencias') ?>">Ver todas</a>
    </section>

    <section class="tarjeta">
        <h2>Producciones</h2>
        <p class="cifra-panel"><?= count($abiertas) ?></p>
        <p class="meta">
            abierta<?= count($abiertas) === 1 ? '' : 's' ?>
            <?php if ($cerradas > 0): ?>
                · <?= $cerradas ?> cerrada<?= $cerradas === 1 ? '' : 's' ?>
            <?php endif; ?>
        </p>
        <a href="<?= Vista::url('producciones') ?>">Ver producciones</a>
    </section>

    <section class="tarjeta">
        <h2>Talleres</h2>
        <p class="cifra-panel"><?= count($talleres) ?></p>
        <p class="meta">en tu agenda</p>
        <a href="<?= Vista::url('talleres') ?>">Ver talleres</a>
    </section>

    <!-- Qué parte de los costos todavía es prestada. No es un indicador
         decorativo: si la marca costea con precios de otro pero registra su
         consumo real, el histórico deja de medir su realidad. -->
    <section class="tarjeta">
        <h2>Precios tuyos</h2>
        <p class="cifra-panel"><?= $pctPropio ?><span class="unidad">%</span></p>
        <p class="meta">
            <?= (int) $procedencia['propios'] ?> confirmados ·
            <?= (int) $procedencia['estimados'] ?> del catálogo
        </p>
        <a href="<?= Vista::url('insumos') ?>">Corregir precios</a>
    </section>

</div>

<?php if ($cerradas < 2): ?>
    <section class="tarjeta">
        <h2>Todavía estamos aprendiendo</h2>
        <p>
            <?php if ($cerradas === 0): ?>
                Cuando cierres tu primera producción, MOLDE va a comparar lo que
                estimó con lo que el taller gastó de verdad.
            <?php else: ?>
                Llevas una producción cerrada. Con una sola no se puede distinguir
                una costumbre de una casualidad, así que todavía no se ajusta nada.
            <?php endif; ?>
            A partir de la segunda, las estimaciones empiezan a salir corregidas
            con tu histórico.
        </p>
        <p class="nota">
            Es lo único que este sistema tiene y una calculadora de costos no:
            estima, el taller produce, alguien escribe un número, y la siguiente
            estimación sale mejor.
        </p>
    </section>
<?php endif; ?>
