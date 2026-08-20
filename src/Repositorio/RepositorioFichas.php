<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use Trazo\Nucleo\BaseDatos;

/**
 * Fichas técnicas emitidas y las cotizaciones que llegan por ellas.
 */
final class RepositorioFichas
{
    /**
     * Emite una versión nueva de la ficha de una referencia.
     *
     * Cada emisión crea una fila nueva con su propio token. Las
     * anteriores siguen existiendo y siguen abriendo: si un taller ya
     * tiene el enlace de la versión 2 en el celular, ese enlace debe
     * seguir mostrando exactamente lo que cotizó, no lo que la marca
     * cambió después.
     *
     * @param array<string, mixed> $snapshot
     * @return array{id: int, version: int, token: string}
     */
    public function emitir(int $referenciaId, array $snapshot): array
    {
        return BaseDatos::transaccion(function () use ($referenciaId, $snapshot): array {
            $version = 1 + (int) BaseDatos::valor(
                'SELECT COALESCE(MAX(version), 0) FROM fichas WHERE referencia_id = ?',
                [$referenciaId]
            );

            $token = self::nuevoToken();

            BaseDatos::consultar(
                'INSERT INTO fichas (referencia_id, version, token_publico, snapshot)
                 VALUES (?,?,?,?)',
                [
                    $referenciaId,
                    $version,
                    $token,
                    json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                ]
            );

            return [
                'id'      => (int) BaseDatos::conexion()->lastInsertId(),
                'version' => $version,
                'token'   => $token,
            ];
        });
    }

    /**
     * Token del enlace público.
     *
     * 32 bytes de random_bytes(), que es el generador criptográfico del
     * sistema, no rand() ni uniqid(). Se codifica en base64 sin los
     * caracteres que se rompen dentro de una URL. Son 256 bits: adivinar
     * uno por fuerza bruta no es una amenaza realista, que es lo que
     * permite prescindir de cuenta para el taller.
     */
    public static function nuevoToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    /**
     * Busca una ficha por su token público. No pide sesión: es el punto
     * de entrada del taller.
     *
     * @return array<string, mixed>|null
     */
    public function porToken(string $token): ?array
    {
        // Se descarta cualquier cosa que no tenga la forma de un token
        // antes de tocar la base de datos.
        if (!preg_match('/^[A-Za-z0-9\-_]{40,50}$/', $token)) {
            return null;
        }

        return BaseDatos::fila(
            'SELECT f.*, r.nombre AS referencia_nombre, r.id AS referencia_id, m.nombre AS marca_nombre
               FROM fichas f
               JOIN referencias r ON r.id = f.referencia_id
               JOIN marcas m      ON m.id = r.marca_id
              WHERE f.token_publico = ? AND f.revocada_en IS NULL',
            [$token]
        );
    }

    /** @return array<string, mixed>|null */
    public function buscar(int $marcaId, int $fichaId): ?array
    {
        return BaseDatos::fila(
            'SELECT f.*, r.nombre AS referencia_nombre
               FROM fichas f
               JOIN referencias r ON r.id = f.referencia_id
              WHERE f.id = ? AND r.marca_id = ?',
            [$fichaId, $marcaId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function deReferencia(int $marcaId, int $referenciaId): array
    {
        return BaseDatos::filas(
            'SELECT f.id, f.version, f.token_publico, f.generada_en, f.revocada_en,
                    (SELECT COUNT(*) FROM cotizaciones c WHERE c.ficha_id = f.id) AS cotizaciones
               FROM fichas f
               JOIN referencias r ON r.id = f.referencia_id
              WHERE f.referencia_id = ? AND r.marca_id = ?
              ORDER BY f.version DESC',
            [$referenciaId, $marcaId]
        );
    }

    public function revocar(int $marcaId, int $fichaId): void
    {
        BaseDatos::consultar(
            'UPDATE fichas f
               JOIN referencias r ON r.id = f.referencia_id
                SET f.revocada_en = NOW()
              WHERE f.id = ? AND r.marca_id = ?',
            [$fichaId, $marcaId]
        );
    }

    // -----------------------------------------------------------------
    // Cotizaciones
    // -----------------------------------------------------------------

    /**
     * Guarda una cotización enviada desde el enlace público.
     *
     * @param array<string, mixed> $datos
     */
    public function guardarCotizacion(int $fichaId, array $datos, ?string $ip): void
    {
        BaseDatos::consultar(
            'INSERT INTO cotizaciones
                (ficha_id, taller_nombre, contacto, costo_confeccion_unitario,
                 dias_entrega, observaciones, ip_origen)
             VALUES (?,?,?,?,?,?,?)',
            [
                $fichaId,
                trim((string) $datos['taller_nombre']),
                ($datos['contacto'] ?? '') !== '' ? trim((string) $datos['contacto']) : null,
                (float) $datos['costo_confeccion_unitario'],
                ($datos['dias_entrega'] ?? '') !== '' ? (int) $datos['dias_entrega'] : null,
                ($datos['observaciones'] ?? '') !== '' ? trim((string) $datos['observaciones']) : null,
                $ip !== null ? @inet_pton($ip) : null,
            ]
        );
    }

    /**
     * Cuántas cotizaciones llegaron desde una IP en la última hora.
     *
     * Es todo el control antispam que necesita un formulario que solo
     * acepta números y un nombre. No se bloquea por ficha: dos talleres
     * distintos pueden cotizar la misma, y un taller puede cotizar varias
     * fichas de la misma marca.
     */
    public function cotizacionesRecientesDe(?string $ip): int
    {
        if ($ip === null) {
            return 0;
        }

        $binario = @inet_pton($ip);

        if ($binario === false) {
            return 0;
        }

        return (int) BaseDatos::valor(
            'SELECT COUNT(*) FROM cotizaciones
              WHERE ip_origen = ? AND creada_en > (NOW() - INTERVAL 1 HOUR)',
            [$binario]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function cotizacionesDe(int $marcaId, int $referenciaId): array
    {
        return BaseDatos::filas(
            'SELECT c.*, f.version
               FROM cotizaciones c
               JOIN fichas f      ON f.id = c.ficha_id
               JOIN referencias r ON r.id = f.referencia_id
              WHERE r.id = ? AND r.marca_id = ?
              ORDER BY c.creada_en DESC',
            [$referenciaId, $marcaId]
        );
    }
}
