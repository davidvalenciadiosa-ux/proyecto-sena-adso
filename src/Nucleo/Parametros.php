<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

use RuntimeException;

/**
 * Acceso a las constantes del modelo (config/parametros.php).
 *
 * Se separa de la configuración de infraestructura (config.php, que
 * lleva credenciales) porque son cosas distintas: una se cambia al
 * mover el proyecto de máquina, la otra solo se cambia si se decide
 * cambiar el modelo.
 */
final class Parametros
{
    /** @var array<string, mixed>|null */
    private static ?array $valores = null;

    private function __construct()
    {
    }

    /**
     * Devuelve un parámetro por su clave.
     *
     * No acepta valor por defecto a propósito: si una clave no existe es
     * un error de programación, no una situación que haya que tolerar en
     * silencio dentro de un cálculo de costos.
     */
    public static function obtener(string $clave): mixed
    {
        $valores = self::todos();

        if (!array_key_exists($clave, $valores)) {
            throw new RuntimeException(
                "El parámetro «{$clave}» no está definido en config/parametros.php."
            );
        }

        return $valores[$clave];
    }

    public static function numero(string $clave): float
    {
        return (float) self::obtener($clave);
    }

    public static function entero(string $clave): int
    {
        return (int) self::obtener($clave);
    }

    /**
     * @return array<string, mixed>
     */
    public static function todos(): array
    {
        if (self::$valores !== null) {
            return self::$valores;
        }

        $ruta = dirname(__DIR__, 2) . '/config/parametros.php';

        if (!is_file($ruta)) {
            throw new RuntimeException('Falta config/parametros.php.');
        }

        /** @var array<string, mixed> $valores */
        $valores = require $ruta;
        self::$valores = $valores;

        return self::$valores;
    }
}
