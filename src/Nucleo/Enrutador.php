<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

/**
 * Enrutador mínimo.
 *
 * Cada ruta declara si exige sesión iniciada. El control de acceso vive
 * aquí y no dentro de cada controlador: si estuviera repartido, bastaría
 * olvidarlo una vez para dejar una página abierta.
 */
final class Enrutador
{
    /** @var array<string, array{0: callable, 1: bool}> ruta => [manejador, exigeSesion] */
    private array $rutas = [];

    public function registrar(string $ruta, callable $manejador, bool $exigeSesion = true): void
    {
        $this->rutas[$ruta] = [$manejador, $exigeSesion];
    }

    public function despachar(string $ruta): void
    {
        $ruta = trim($ruta, '/');

        if ($ruta === '') {
            $ruta = 'inicio';
        }

        if (!isset($this->rutas[$ruta])) {
            http_response_code(404);
            Vista::render('error', [
                'codigo'  => 404,
                'mensaje' => 'La página que buscas no existe.',
            ], 'Página no encontrada · TRAZO');

            return;
        }

        [$manejador, $exigeSesion] = $this->rutas[$ruta];

        if ($exigeSesion && !Sesion::hayUsuario()) {
            Sesion::mensaje('Entra a tu cuenta para continuar.', 'aviso');
            self::redirigir('entrar');
        }

        $manejador();
    }

    /**
     * @param array<string, string|int> $parametros
     */
    public static function redirigir(string $ruta, array $parametros = []): never
    {
        header('Location: ' . Vista::url($ruta, $parametros));
        exit;
    }

    public static function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}
