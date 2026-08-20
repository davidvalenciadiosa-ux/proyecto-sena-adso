<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Punto único de acceso a la base de datos.
 *
 * Decisiones de configuración y por qué:
 *
 *  - ERRMODE_EXCEPTION: un error de SQL debe interrumpir la operación,
 *    no seguir de largo devolviendo false y contaminando un cálculo de
 *    costos con datos incompletos.
 *
 *  - EMULATE_PREPARES en false: obliga a que las sentencias preparadas
 *    las procese el motor y no PHP. Es la defensa real contra inyección
 *    SQL y además conserva los tipos numéricos.
 *
 *  - Los campos JSON del esquema se leen como texto y se decodifican en
 *    PHP. MariaDB 10.4 (la que trae XAMPP) no tiene JSON_TABLE, así que
 *    nunca se consultan desde SQL.
 */
final class BaseDatos
{
    /** Instancia única de la conexión (patrón Singleton). */
    private static ?PDO $conexion = null;

    /** Configuración cargada desde config/config.php. */
    private static ?array $config = null;

    /**
     * Profundidad de transacciones anidadas.
     *
     * PDO no soporta anidarlas: llamar dos veces a beginTransaction()
     * lanza una excepción. Pero sí hace falta que una operación que ya
     * es transaccional (guardar una referencia) se pueda invocar dentro
     * de otra más grande. Se lleva la cuenta y solo la más externa abre
     * y cierra de verdad.
     */
    private static int $profundidad = 0;

    /** Clase de utilidad: no se instancia. */
    private function __construct()
    {
    }

    /**
     * Devuelve la conexión PDO, creándola la primera vez que se pide.
     */
    public static function conexion(): PDO
    {
        if (self::$conexion instanceof PDO) {
            return self::$conexion;
        }

        $bd = self::config()['bd'];

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $bd['host'],
            (int) $bd['puerto'],
            $bd['nombre'],
            $bd['charset']
        );

        try {
            self::$conexion = new PDO(
                $dsn,
                $bd['usuario'],
                $bd['password'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]
            );
        } catch (PDOException $e) {
            // No se propaga el mensaje original hacia afuera: puede
            // contener credenciales o la ruta del servidor.
            throw new RuntimeException(
                'No se pudo conectar a la base de datos «' . $bd['nombre'] . '». '
                . 'Verifica que MySQL esté iniciado en XAMPP y que config/config.php '
                . 'tenga las credenciales correctas.',
                0,
                $e
            );
        }

        return self::$conexion;
    }

    /**
     * Lee la configuración de la aplicación (config/config.php).
     *
     * @return array<string, mixed>
     */
    public static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $ruta = dirname(__DIR__, 2) . '/config/config.php';

        if (!is_file($ruta)) {
            throw new RuntimeException(
                'Falta config/config.php. Copia config/config.example.php '
                . 'como config/config.php y ajusta las credenciales.'
            );
        }

        /** @var array<string, mixed> $config */
        $config = require $ruta;
        self::$config = $config;

        return self::$config;
    }

    /**
     * Atajo para una consulta preparada.
     *
     * @param array<string|int, mixed> $parametros
     */
    public static function consultar(string $sql, array $parametros = []): \PDOStatement
    {
        $sentencia = self::conexion()->prepare($sql);
        $sentencia->execute($parametros);

        return $sentencia;
    }

    /**
     * Devuelve todas las filas de una consulta.
     *
     * @param array<string|int, mixed> $parametros
     * @return array<int, array<string, mixed>>
     */
    public static function filas(string $sql, array $parametros = []): array
    {
        return self::consultar($sql, $parametros)->fetchAll();
    }

    /**
     * Devuelve la primera fila, o null si no hay resultados.
     *
     * @param array<string|int, mixed> $parametros
     * @return array<string, mixed>|null
     */
    public static function fila(string $sql, array $parametros = []): ?array
    {
        $fila = self::consultar($sql, $parametros)->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Devuelve un solo valor escalar.
     *
     * @param array<string|int, mixed> $parametros
     */
    public static function valor(string $sql, array $parametros = []): mixed
    {
        $valor = self::consultar($sql, $parametros)->fetchColumn();

        return $valor === false ? null : $valor;
    }

    /**
     * Decodifica un campo JSON del esquema.
     *
     * Los JSON del esquema se guardan como texto porque MariaDB 10.4 los
     * trata como LONGTEXT. Toda la interpretación ocurre aquí, en PHP.
     *
     * @return array<string, mixed>
     */
    public static function json(?string $texto): array
    {
        if ($texto === null || $texto === '') {
            return [];
        }

        $datos = json_decode($texto, true);

        if (!is_array($datos)) {
            throw new RuntimeException(
                'El campo JSON almacenado no es válido: ' . json_last_error_msg()
            );
        }

        return $datos;
    }

    /**
     * Ejecuta una operación dentro de una transacción.
     *
     * Se puede anidar: solo la llamada más externa abre y confirma. Si
     * algo falla a cualquier nivel, la excepción sube hasta la más
     * externa y allí se revierte todo. Así una operación compuesta nunca
     * queda a medias, que es justo lo que pasaría al guardar una
     * referencia si fallara al insertar el último proceso.
     */
    public static function transaccion(callable $operacion): mixed
    {
        self::iniciarTransaccion();

        try {
            $resultado = $operacion();
            self::confirmar();

            return $resultado;
        } catch (\Throwable $e) {
            self::revertir();

            throw $e;
        }
    }

    public static function iniciarTransaccion(): void
    {
        if (self::$profundidad === 0) {
            self::conexion()->beginTransaction();
        }

        self::$profundidad++;
    }

    public static function confirmar(): void
    {
        self::$profundidad = max(0, self::$profundidad - 1);

        if (self::$profundidad === 0 && self::conexion()->inTransaction()) {
            self::conexion()->commit();
        }
    }

    public static function revertir(): void
    {
        self::$profundidad = max(0, self::$profundidad - 1);

        if (self::$profundidad === 0 && self::conexion()->inTransaction()) {
            self::conexion()->rollBack();
        }
    }

    /**
     * Cierra la conexión. Útil en los scripts de CLI.
     */
    public static function cerrar(): void
    {
        self::$conexion = null;
        self::$profundidad = 0;
    }
}
