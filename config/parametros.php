<?php

declare(strict_types=1);

/**
 * TRAZO — Constantes del modelo.
 *
 * No son datos de la aplicación sino decisiones de diseño: no se editan
 * desde ninguna pantalla y no cambian entre una referencia y otra. Por
 * eso viven aquí y no en una tabla. Están centralizadas para que no haya
 * números sueltos dentro de los motores y para poder sustentar de dónde
 * sale cada uno.
 */

return [

    // -----------------------------------------------------------------
    // Motor de consumo
    // -----------------------------------------------------------------

    // Centímetros de orillo que se descuentan del ancho del rollo antes
    // de calcular cuántas piezas caben por fila. El orillo es el borde
    // tejido del rollo: existe físicamente pero no es cortable.
    'orillo_cm' => 2.0,

    // Aprovechamiento del tendido. El trazo por filas rectangulares no
    // captura que las piezas reales tienen curvas (sisas, escotes,
    // hombros) y que entre ellas queda tela muerta. Este factor modela
    // ese desperdicio geométrico. Es el valor por defecto: cada
    // referencia guarda el suyo en referencias.eficiencia_corte.
    'eficiencia_corte_default' => 0.85,

    // Distancia a la que se considera que una pieza está "cerca" de un
    // umbral de ancho de tela. Si con menos de estos centímetros de
    // cambio se gana o se pierde una pieza por fila, el motor lo avisa.
    'umbral_proximidad_cm' => 3.0,


    // -----------------------------------------------------------------
    // Motor de calibración
    // -----------------------------------------------------------------

    // Producciones cerradas que se necesitan antes de aplicar un factor.
    // Con una sola muestra el ajuste sería ruido, no aprendizaje.
    'calibracion_muestras_minimas' => 2,

    // Topes del factor de ajuste. Protegen el histórico de un consumo
    // real mal digitado: un cero de más no puede arrastrar todas las
    // estimaciones futuras.
    'calibracion_factor_min' => 0.70,
    'calibracion_factor_max' => 1.50,


    // -----------------------------------------------------------------
    // Costos
    // -----------------------------------------------------------------

    'moneda' => 'COP',

    // IVA colombiano. Informativo: el costeo trabaja antes de IVA.
    'iva_pct' => 19.0,

    // La curva de escala se construye RELATIVA al lote del usuario, no
    // con cifras fijas. Mostrarle a alguien que produce 30 unidades el
    // costo a 200 es enseñarle un ahorro que no puede tomar: el objetivo
    // es que decida mejor su próxima producción, no que se sienta
    // pequeño. Se llega hasta el triple de lo que hace hoy.
    'curva_escala_multiplos' => [0.5, 1, 2, 3],

    // Y si quiere mirar más lejos, lo pide explícitamente.
    'curva_escala_multiplos_extendida' => [0.5, 1, 2, 3, 5, 10],
];
