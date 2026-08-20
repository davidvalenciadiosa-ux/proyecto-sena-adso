<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

/**
 * Manejo de la sesión del usuario.
 *
 * Decisiones de seguridad y por qué:
 *
 *  - httponly: la cookie de sesión no es legible desde JavaScript, así
 *    un XSS no puede robar la sesión.
 *  - samesite Lax: la cookie no viaja en peticiones desde otro sitio,
 *    que es la primera defensa contra CSRF.
 *  - use_strict_mode: el servidor no acepta identificadores de sesión
 *    inventados por el cliente (fijación de sesión).
 *  - regenerar el id al entrar: aunque alguien conociera el id previo,
 *    deja de servir en el momento del login.
 */
final class Sesion
{
    private function __construct()
    {
    }

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,          // dura hasta que se cierre el navegador
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            // 'secure' => true  ->  activar cuando el sitio use HTTPS
        ]);

        ini_set('session.use_strict_mode', '1');
        session_name('TRAZOSESSID');
        session_start();
    }

    public static function autenticar(int $usuarioId, int $marcaId, string $nombre): void
    {
        self::iniciar();
        session_regenerate_id(true);

        $_SESSION['usuario_id'] = $usuarioId;
        $_SESSION['marca_id']   = $marcaId;
        $_SESSION['nombre']     = $nombre;
    }

    public static function cerrar(): void
    {
        self::iniciar();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
    }

    public static function hayUsuario(): bool
    {
        self::iniciar();

        return isset($_SESSION['usuario_id']);
    }

    public static function usuarioId(): int
    {
        self::iniciar();

        return (int) ($_SESSION['usuario_id'] ?? 0);
    }

    /**
     * Marca activa. Es el filtro de aislamiento de datos: todas las
     * consultas del sistema se acotan a esta marca, para que ningún
     * usuario pueda leer ni tocar las referencias de otro cambiando un
     * id en la URL.
     */
    public static function marcaId(): int
    {
        self::iniciar();

        return (int) ($_SESSION['marca_id'] ?? 0);
    }

    public static function nombre(): string
    {
        self::iniciar();

        return (string) ($_SESSION['nombre'] ?? '');
    }

    /** Guarda un mensaje que se muestra una sola vez, en la página siguiente. */
    public static function mensaje(string $texto, string $tipo = 'ok'): void
    {
        self::iniciar();
        $_SESSION['mensajes'][] = ['texto' => $texto, 'tipo' => $tipo];
    }

    /** @return array<int, array{texto: string, tipo: string}> */
    public static function tomarMensajes(): array
    {
        self::iniciar();
        $mensajes = $_SESSION['mensajes'] ?? [];
        unset($_SESSION['mensajes']);

        return $mensajes;
    }

    /** Conserva lo que el usuario había escrito cuando un formulario falla. */
    public static function recordarFormulario(array $datos): void
    {
        self::iniciar();
        $_SESSION['formulario'] = $datos;
    }

    public static function tomarFormulario(): array
    {
        self::iniciar();
        $datos = $_SESSION['formulario'] ?? [];
        unset($_SESSION['formulario']);

        return $datos;
    }
}
