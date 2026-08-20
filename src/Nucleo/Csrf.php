<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

/**
 * Protección contra CSRF (falsificación de petición entre sitios).
 *
 * El ataque: un sitio cualquiera puede publicar un formulario que apunte
 * a TRAZO. Si la víctima tiene la sesión abierta, el navegador manda la
 * cookie y la acción se ejecuta sin que ella se entere: borrar una
 * referencia, cambiar un precio.
 *
 * La defensa: cada formulario lleva un token que solo existe en la
 * sesión del usuario. Un sitio ajeno no puede leerlo, así que no puede
 * fabricar la petición.
 *
 * La comparación usa hash_equals() y no ==, para que el tiempo que tarda
 * no revele cuántos caracteres del token se acertaron.
 */
final class Csrf
{
    private const CLAVE = '_csrf';

    private function __construct()
    {
    }

    public static function token(): string
    {
        Sesion::iniciar();

        if (empty($_SESSION[self::CLAVE])) {
            $_SESSION[self::CLAVE] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CLAVE];
    }

    /** Campo oculto listo para pegar en un formulario. */
    public static function campo(): string
    {
        return '<input type="hidden" name="' . self::CLAVE . '" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function valido(?string $enviado): bool
    {
        Sesion::iniciar();
        $esperado = $_SESSION[self::CLAVE] ?? '';

        return $enviado !== null && $esperado !== '' && hash_equals($esperado, $enviado);
    }

    /**
     * Corta la ejecución si el token no cuadra.
     * Se llama al principio de toda acción que modifique datos.
     */
    public static function exigir(): void
    {
        if (!self::valido($_POST[self::CLAVE] ?? null)) {
            http_response_code(419);
            exit('La sesión expiró o el formulario no es válido. Vuelve atrás y recarga la página.');
        }
    }

    /**
     * Igual, para peticiones de fetch.
     *
     * El token viaja en una cabecera y no en el cuerpo porque el cuerpo
     * es JSON. Una cabecera personalizada tiene además una propiedad
     * útil: un formulario publicado desde otro sitio no puede añadirla
     * sin que el navegador pida permiso al servidor primero.
     */
    public static function exigirEnApi(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST[self::CLAVE] ?? null);

        if (!self::valido(is_string($token) ? $token : null)) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'error' => 'La sesión expiró. Recarga la página.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}
