<?php

declare(strict_types=1);

/**
 * TRAZO — Catálogo del diseñador público.
 *
 * ---------------------------------------------------------------------
 * TRADUCE ENTRE DOS IDIOMAS
 * ---------------------------------------------------------------------
 * A la izquierda, lo que dice una persona que quiere mandar a hacer
 * camisetas: «normal», «suelta», «con bolsillo», «bordado».
 *
 * A la derecha, lo que necesitan los motores: centímetros de pecho,
 * piezas de patrón, identificadores de insumo.
 *
 * Nadie que entre a la página ve la columna de la derecha. Pero el
 * precio que se le muestra sale de ella, no de una tabla de recargos:
 * cuando elige «suelta», el sistema no le suma $2.000 — recalcula el
 * trazo con 6 cm más de pecho y le dice lo que eso cuesta de verdad.
 *
 * Esa es la diferencia con todos los configuradores del mercado.
 */

return [

    // -----------------------------------------------------------------
    // QUÉ PRENDA
    // -----------------------------------------------------------------
    // Cada prenda declara con qué tipo del catálogo se corresponde, qué
    // preguntas se le hacen, en qué telas se puede hacer y qué roles de
    // tela lleva SIN preguntar.
    //
    // Ese último punto es lo que hace distinto al hoodie: lleva felpa en
    // el cuerpo y rib en puños y pretina. El rib no se elige —viene con
    // la prenda— pero se traza sobre un rollo de 90 cm, la mitad de
    // ancho que la felpa. O sea que una misma prenda tiene DOS escalones
    // distintos, uno por rollo.
    //
    // «sustituye» permite que una prenda cambie las opciones de un grupo
    // sin duplicar el grupo entero: un hoodie holgado no mide lo mismo
    // que una camiseta holgada.
    // -----------------------------------------------------------------
    'prenda' => [
        'titulo'  => '¿Qué vas a mandar a hacer?',
        'ayuda'   => null,
        'defecto' => 'camiseta',
        'opciones' => [

            'camiseta' => [
                'nombre'  => 'Camiseta',
                'detalle' => 'La de siempre',
                'tipo_prenda_id' => 1,
                'grupos'  => ['corte', 'largo', 'manga', 'bolsillo', 'decoracion', 'tela'],
                'telas'   => [1, 2],
                'roles_fijos' => [],
                'confeccion'  => ['base' => 6500, 'bolsillo' => 1200, 'manga_larga' => 900],
            ],

            'hoodie' => [
                'nombre'  => 'Hoodie',
                'detalle' => 'Capucha y bolsillo canguro',
                'tipo_prenda_id' => 3,
                // Sin grupo «manga»: un hoodie es de manga larga y ya.
                'grupos'  => ['corte', 'largo', 'bolsillo', 'decoracion', 'tela'],
                'telas'   => [3],
                // El rib no se pregunta: viene con la prenda. Insumo 4,
                // rollo de 90 cm.
                'roles_fijos' => ['rib' => 4],
                'confeccion'  => ['base' => 14000, 'bolsillo' => 1800, 'manga_larga' => 0],

                'sustituye' => [
                    'corte' => [
                        'titulo' => '¿Cómo te gusta que quede?',
                        'ayuda'  => 'Un hoodie siempre queda más suelto que una camiseta.',
                        'defecto' => 'normal',
                        'opciones' => [
                            'entallada' => ['nombre' => 'Ajustado', 'detalle' => 'Pegado al cuerpo',
                                            'medidas' => ['ancho_pecho' => 56, 'ancho_manga' => 20]],
                            'normal'    => ['nombre' => 'Normal',   'detalle' => 'Como un buzo corriente',
                                            'medidas' => ['ancho_pecho' => 60, 'ancho_manga' => 22]],
                            'holgada'   => ['nombre' => 'Holgado',  'detalle' => 'Cómodo, con aire',
                                            'medidas' => ['ancho_pecho' => 64, 'ancho_manga' => 24]],
                            'oversize'  => ['nombre' => 'Oversize', 'detalle' => 'Bien suelto, hombro caído',
                                            'medidas' => ['ancho_pecho' => 68, 'ancho_manga' => 27]],
                        ],
                    ],
                    'largo' => [
                        'titulo' => '¿Qué tan largo?',
                        'ayuda'  => 'Del hombro hasta abajo, sin contar la pretina.',
                        'defecto' => 'normal',
                        'opciones' => [
                            'corta'  => ['nombre' => 'Cortico', 'detalle' => 'Tipo crop, arriba de la cadera',
                                         'medidas' => ['largo_total' => 62]],
                            'normal' => ['nombre' => 'Normal',  'detalle' => 'Lo de siempre',
                                         'medidas' => ['largo_total' => 70]],
                            'larga'  => ['nombre' => 'Largo',   'detalle' => 'Cae sobre la cadera',
                                         'medidas' => ['largo_total' => 76]],
                        ],
                    ],
                    'bolsillo' => [
                        'titulo' => '¿Le ponemos bolsillo canguro?',
                        'ayuda'  => 'El de adelante, donde uno mete las manos.',
                        'defecto' => 'si',
                        'opciones' => [
                            'no' => ['nombre' => 'Sin bolsillo', 'detalle' => 'Más limpio adelante'],
                            'si' => [
                                'nombre'  => 'Con canguro',
                                'detalle' => 'Lo normal en un hoodie',
                                'medidas' => ['ancho_bolsillo' => 32, 'alto_bolsillo' => 21],
                                'piezas'  => [[
                                    'clave' => 'bolsillo', 'nombre' => 'Bolsillo canguro',
                                    'tela' => 'principal', 'cantidad' => 1,
                                    'ancho' => ['medida' => 'ancho_bolsillo', 'factor' => 1, 'holgura_cm' => 2],
                                    'alto'  => ['medida' => 'alto_bolsillo',  'factor' => 1, 'holgura_cm' => 2],
                                ]],
                            ],
                        ],
                    ],
                    'tela' => [
                        'titulo' => '¿En qué tela?',
                        'ayuda'  => 'Los puños y la pretina van en rib, que viene con la prenda.',
                        'defecto' => 3,
                        'opciones' => [
                            3 => ['nombre' => 'Felpa francesa', 'detalle' => 'La de los buzos · rollo de 1,80 m'],
                        ],
                    ],
                ],
            ],
        ],
    ],


    // -----------------------------------------------------------------
    // Cómo queda de ancha
    // -----------------------------------------------------------------
    'corte' => [
        'titulo'  => '¿Cómo te gusta que quede?',
        'ayuda'   => 'De qué tan pegada al cuerpo estamos hablando.',
        'defecto' => 'normal',
        'opciones' => [
            'entallada' => [
                'nombre'  => 'Ajustada',
                'detalle' => 'Marca la figura',
                'medidas' => ['ancho_pecho' => 48, 'ancho_manga' => 17],
            ],
            'normal' => [
                'nombre'  => 'Normal',
                'detalle' => 'Como una camiseta corriente',
                'medidas' => ['ancho_pecho' => 52, 'ancho_manga' => 19],
            ],
            'holgada' => [
                'nombre'  => 'Holgada',
                'detalle' => 'Cómoda, sin apretar',
                'medidas' => ['ancho_pecho' => 56, 'ancho_manga' => 21],
            ],
            'oversize' => [
                'nombre'  => 'Oversize',
                'detalle' => 'Bien suelta, hombro caído',
                'medidas' => ['ancho_pecho' => 60, 'ancho_manga' => 24],
            ],
        ],
    ],

    // -----------------------------------------------------------------
    // Cuánto le llega de largo
    // -----------------------------------------------------------------
    'largo' => [
        'titulo'  => '¿Qué tan larga?',
        'ayuda'   => 'Medido desde el hombro hasta abajo.',
        'defecto' => 'normal',
        'opciones' => [
            'corta'  => ['nombre' => 'Cortica',   'detalle' => 'Queda arriba de la cadera', 'medidas' => ['largo_total' => 64]],
            'normal' => ['nombre' => 'Normal',    'detalle' => 'Tapa la pretina',           'medidas' => ['largo_total' => 71]],
            'larga'  => ['nombre' => 'Larga',     'detalle' => 'Cae sobre la cadera',       'medidas' => ['largo_total' => 78]],
        ],
    ],

    // -----------------------------------------------------------------
    // Manga
    // -----------------------------------------------------------------
    'manga' => [
        'titulo'  => '¿Manga corta o larga?',
        'ayuda'   => null,
        'defecto' => 'corta',
        'opciones' => [
            'sisa'  => ['nombre' => 'Sin manga', 'detalle' => 'Esqueleto',        'medidas' => ['largo_manga' => 4],  'sin_piezas' => ['manga']],
            'corta' => ['nombre' => 'Corta',     'detalle' => 'Lo de siempre',    'medidas' => ['largo_manga' => 20]],
            'tresc' => ['nombre' => 'Tres cuartos', 'detalle' => 'Hasta el codo', 'medidas' => ['largo_manga' => 38]],
            'larga' => ['nombre' => 'Larga',     'detalle' => 'Hasta la muñeca',  'medidas' => ['largo_manga' => 58]],
        ],
    ],

    // -----------------------------------------------------------------
    // Bolsillo · añade una pieza de patrón, o sea tela de verdad
    // -----------------------------------------------------------------
    'bolsillo' => [
        'titulo'  => '¿Le ponemos bolsillo?',
        'ayuda'   => 'Uno en el pecho, al lado izquierdo.',
        'defecto' => 'no',
        'opciones' => [
            'no' => ['nombre' => 'Sin bolsillo', 'detalle' => null],
            'si' => [
                'nombre'  => 'Con bolsillo',
                'detalle' => 'En el pecho',
                'medidas' => ['ancho_bolsillo' => 13, 'alto_bolsillo' => 14],
                'piezas'  => [[
                    'clave' => 'bolsillo', 'nombre' => 'Bolsillo', 'tela' => 'principal', 'cantidad' => 1,
                    'ancho' => ['medida' => 'ancho_bolsillo', 'factor' => 1, 'holgura_cm' => 2],
                    'alto'  => ['medida' => 'alto_bolsillo',  'factor' => 1, 'holgura_cm' => 3],
                ]],
            ],
        ],
    ],

    // -----------------------------------------------------------------
    // Decoración · cada opción apunta a un insumo REAL del catálogo,
    // con su forma de cobrar. El montaje de una serigrafía se paga una
    // vez por lote: por eso estampar 10 camisetas sale carísimo por
    // prenda y estampar 200 casi no se nota. El sistema lo demuestra
    // solo, sin que nadie tenga que explicarlo.
    // -----------------------------------------------------------------
    'decoracion' => [
        'titulo'  => '¿Le vas a poner algo encima?',
        'ayuda'   => 'Un logo, un dibujo, un texto.',
        'defecto' => 'ninguna',
        'opciones' => [
            'ninguna' => ['nombre' => 'Nada', 'detalle' => 'Lisa'],
            'serigrafia' => [
                'nombre'  => 'Estampado normal',
                'detalle' => 'Un color. Lo más común y lo más barato en cantidad',
                'insumo'  => 6,
            ],
            'dtf' => [
                'nombre'  => 'Estampado a todo color',
                'detalle' => 'Fotos, degradados, muchos colores. Sin costo de montaje',
                'insumo'  => 11,
            ],
            'relieve' => [
                'nombre'  => 'Alto relieve',
                'detalle' => 'El estampado sobresale, se siente al tocarlo',
                'insumo'  => 9,
            ],
            'bordado' => [
                'nombre'  => 'Bordado',
                'detalle' => 'Con hilo. Se ve más fino y dura más',
                'insumo'  => 10,
            ],
        ],
    ],

    // -----------------------------------------------------------------
    // Tela · lo unico que se nombra por su nombre, porque el ancho del
    // rollo cambia el trazo y es el dato que hace no lineal al costo.
    // -----------------------------------------------------------------
    'tela' => [
        'titulo'  => '¿En qué tela?',
        'ayuda'   => 'La más común para camisetas es el jersey de algodón.',
        'defecto' => 1,
        'opciones' => [
            1 => ['nombre' => 'Algodón normal',  'detalle' => 'Jersey 30/1 · rollo de 1,50 m'],
            2 => ['nombre' => 'Algodón, rollo angosto', 'detalle' => 'Jersey 30/1 · rollo de 1,20 m'],
            3 => ['nombre' => 'Felpa (tipo buzo)', 'detalle' => 'Más gruesa y abrigada · rollo de 1,80 m'],
        ],
    ],

    // -----------------------------------------------------------------
    // Insumos que lleva toda prenda, sin preguntar. Nadie que quiera
    // mandar a hacer camisetas está pensando en el cono de hilo.
    // -----------------------------------------------------------------
    'siempre' => [
        5 => 1.0,   // marquilla de talla
        7 => 1.0,   // hilo, se cobra por lote
        8 => 1.0,   // bolsa
    ],

    // -----------------------------------------------------------------
    // Confección: lo que cobra el taller por armarla.
    // -----------------------------------------------------------------
    'confeccion' => [
        'base'      => 6500,   // camiseta sencilla
        'bolsillo'  => 1200,   // pegar el bolsillo
        'manga_larga' => 900,  // manga larga da mas trabajo
    ],

    // -----------------------------------------------------------------
    // Cantidades que se ofrecen. La primera es a propósito pequeña: es
    // donde el costo por prenda duele, y verlo es el punto.
    // -----------------------------------------------------------------
    'cantidades' => [10, 25, 50, 100, 200],
    'cantidad_defecto' => 50,

    // Curva de tallas por defecto, en proporción. Se reparte sobre la
    // cantidad elegida sin que el usuario tenga que decidir nada.
    'curva' => ['S' => 0.20, 'M' => 0.35, 'L' => 0.30, 'XL' => 0.15],

    // Margen con el que se sugiere el precio de venta.
    'margen_pct' => 55.0,
];
