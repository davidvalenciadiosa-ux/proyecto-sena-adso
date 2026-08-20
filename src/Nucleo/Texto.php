<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

/**
 * Textos legibles para el usuario.
 *
 * Las medidas se llaman internamente `ancho_pecho`, `largo_total`. En
 * pantalla tienen que leerse como las nombra un patronista.
 *
 * Se usa un diccionario y no una regla automática porque no hay ninguna
 * regla que funcione: «ancho_pecho» quiere «de» en medio y «largo_total»
 * no. Intentar deducirlo produce cosas como «Largo de total». Un mapa
 * explícito es más largo y no se equivoca.
 */
final class Texto
{
    private const MEDIDAS = [
        'ancho_pecho'     => 'Ancho de pecho',
        'largo_total'     => 'Largo total',
        'ancho_manga'     => 'Ancho de manga',
        'largo_manga'     => 'Largo de manga',
        'contorno_cuello' => 'Contorno de cuello',
        'alto_cuello'     => 'Alto del cuello',
        'ancho_capucha'   => 'Ancho de capucha',
        'alto_capucha'    => 'Alto de capucha',
        'ancho_bolsillo'  => 'Ancho del bolsillo',
        'alto_bolsillo'   => 'Alto del bolsillo',
        'largo_puno'      => 'Largo del puño',
        'alto_puno'       => 'Alto del puño',
        'largo_pretina'   => 'Largo de pretina',
        'alto_pretina'    => 'Alto de pretina',
        'ancho_cuerpo'    => 'Ancho del cuerpo',
        'alto_cuerpo'     => 'Alto del cuerpo',
    ];

    private function __construct()
    {
    }

    /**
     * Nombre legible de una medida.
     *
     * Para una medida que no esté en el diccionario —un tipo de prenda
     * nuevo— se cae en algo razonable: guiones bajos por espacios. Nunca
     * en algo incorrecto.
     */
    public static function medida(string $clave): string
    {
        return self::MEDIDAS[$clave] ?? ucfirst(str_replace('_', ' ', $clave));
    }

    /** Une una lista con comas y una «y» al final. */
    public static function lista(array $elementos): string
    {
        $elementos = array_values(array_unique($elementos));
        $cuantos   = count($elementos);

        if ($cuantos === 0) {
            return '';
        }

        if ($cuantos === 1) {
            return (string) $elementos[0];
        }

        $ultimo = array_pop($elementos);

        return implode(', ', $elementos) . ' y ' . $ultimo;
    }
}
