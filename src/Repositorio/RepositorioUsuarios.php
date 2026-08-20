<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use PDO;
use Trazo\Nucleo\BaseDatos;

/**
 * Usuarios y su marca.
 *
 * Registrarse crea dos filas en una transacción: el usuario y su marca.
 * Van juntas porque una marca sin dueño o un usuario sin marca dejarían
 * el sistema en un estado desde el que no se puede hacer nada.
 */
final class RepositorioUsuarios
{
    public function buscarPorEmail(string $email): ?array
    {
        return BaseDatos::fila(
            'SELECT id, nombre, email, password_hash FROM usuarios WHERE email = ?',
            [mb_strtolower(trim($email))]
        );
    }

    public function existeEmail(string $email): bool
    {
        return $this->buscarPorEmail($email) !== null;
    }

    /**
     * Crea usuario y marca. Devuelve [usuario_id, marca_id].
     *
     * @return array{0: int, 1: int}
     */
    public function registrar(string $nombre, string $email, string $password, string $nombreMarca): array
    {
        return BaseDatos::transaccion(static function () use ($nombre, $email, $password, $nombreMarca): array {
            $pdo = BaseDatos::conexion();

            BaseDatos::consultar(
                'INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)',
                [
                    trim($nombre),
                    mb_strtolower(trim($email)),
                    // PASSWORD_DEFAULT deja que PHP elija el algoritmo vigente.
                    // Nunca se guarda la contraseña, solo su hash con sal.
                    password_hash($password, PASSWORD_DEFAULT),
                ]
            );

            $usuarioId = (int) $pdo->lastInsertId();

            BaseDatos::consultar(
                'INSERT INTO marcas (usuario_id, nombre) VALUES (?, ?)',
                [$usuarioId, trim($nombreMarca)]
            );

            return [$usuarioId, (int) $pdo->lastInsertId()];
        });
    }

    /**
     * Verifica credenciales.
     *
     * Si el email no existe se ejecuta igualmente un password_verify
     * contra un hash falso. Así el tiempo de respuesta es parecido en
     * los dos casos y no se puede averiguar qué correos están
     * registrados midiendo cuánto tarda el servidor.
     */
    public function verificar(string $email, string $password): ?array
    {
        $usuario = $this->buscarPorEmail($email);

        if ($usuario === null) {
            password_verify($password, '$2y$10$usuarioInexistenteUsuarioInexistenteUsuarioInexistentexx');

            return null;
        }

        if (!password_verify($password, $usuario['password_hash'])) {
            return null;
        }

        return $usuario;
    }

    public function marcaDe(int $usuarioId): ?array
    {
        return BaseDatos::fila(
            'SELECT id, nombre FROM marcas WHERE usuario_id = ? ORDER BY id LIMIT 1',
            [$usuarioId]
        );
    }
}
