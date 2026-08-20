<?php

declare(strict_types=1);

namespace Trazo\Repositorio;

use Trazo\Nucleo\BaseDatos;

/**
 * Talleres vistos desde una marca.
 *
 * Mismo alcance que los insumos: la marca ve los talleres semilla
 * (marca_id NULL, que son el punto de partida de todo el mundo) y los
 * suyos. Nunca los de otra marca.
 *
 * ---------------------------------------------------------------------
 * POR QUÉ ESTA TABLA NO TIENE ESTRELLAS
 * ---------------------------------------------------------------------
 * Aquí no hay calificación, ni reseñas, ni sello de «verificado». La
 * puntualidad no se pregunta: se calcula comparando la fecha pactada con
 * la de entrega, y ese dato ya está en `producciones`. Una estrella
 * promedia opiniones; «entregó tarde en 2 de 5 producciones» es un hecho
 * del histórico de esta marca.
 *
 * Las columnas `es_patrocinado` y `trabajos_completados` existen en el
 * esquema y siguen sin uso, por decisión D-10. Este repositorio no las
 * lee ni las escribe: una insignia «Recomendado» respaldada por una
 * columna llamada `es_patrocinado` sería publicidad disfrazada de
 * consejo.
 */
final class RepositorioTalleres
{
    /**
     * Todos los talleres a la vista de una marca, con lo que su propio
     * histórico dice de cada uno.
     *
     * El desempeño sale de las producciones YA ENTREGADAS y de esta
     * marca. Un taller compartido puede tener un histórico distinto para
     * cada marca, y eso es correcto: es su experiencia, no una nota.
     *
     * @return array<int, array<string, mixed>>
     */
    public function todos(int $marcaId): array
    {
        $sql = "SELECT t.*,
                       COUNT(p.id)                                        AS producciones,
                       SUM(CASE WHEN p.estado = 'entregada' THEN 1 ELSE 0 END) AS entregadas,
                       SUM(CASE WHEN p.estado = 'entregada'
                                 AND p.fecha_pactada IS NOT NULL
                                 AND p.fecha_entregada > p.fecha_pactada
                                THEN 1 ELSE 0 END)                        AS tarde,
                       MAX(p.fecha_entregada)                             AS ultima
                  FROM talleres t
                  LEFT JOIN producciones p
                         ON p.taller_id = t.id
                        AND p.referencia_id IN (
                            SELECT id FROM referencias WHERE marca_id = :marca_alcance
                        )
                 WHERE t.marca_id IS NULL OR t.marca_id = :marca_propio
                 GROUP BY t.id
                 ORDER BY (t.marca_id IS NULL), t.nombre";

        $filas = BaseDatos::consultar($sql, [
            'marca_alcance' => $marcaId,
            'marca_propio'  => $marcaId,
        ])->fetchAll();

        return array_map([$this, 'normalizar'], $filas);
    }

    /** Uno solo, o null si no existe o no es de esta marca. */
    public function buscar(int $marcaId, int $id): ?array
    {
        $sql = 'SELECT * FROM talleres
                 WHERE id = :id AND (marca_id IS NULL OR marca_id = :marca)';

        $fila = BaseDatos::consultar($sql, ['id' => $id, 'marca' => $marcaId])->fetch();

        return $fila === false ? null : $this->normalizar($fila);
    }

    /**
     * Los que sirven para rellenar un desplegable al abrir una producción.
     *
     * @return array<int, array{id: int, nombre: string, ciudad: string}>
     */
    public function paraElegir(int $marcaId): array
    {
        $sql = 'SELECT id, nombre, ciudad FROM talleres
                 WHERE marca_id IS NULL OR marca_id = :marca
                 ORDER BY (marca_id IS NULL), nombre';

        return array_map(
            static fn (array $f): array => [
                'id'     => (int) $f['id'],
                'nombre' => (string) $f['nombre'],
                'ciudad' => (string) $f['ciudad'],
            ],
            BaseDatos::consultar($sql, ['marca' => $marcaId])->fetchAll()
        );
    }

    /** Crea un taller de esta marca. Devuelve su id. */
    public function crear(int $marcaId, array $datos): int
    {
        $sql = 'INSERT INTO talleres (marca_id, nombre, ciudad, contacto, telefono)
                VALUES (?,?,?,?,?)';

        BaseDatos::consultar($sql, [
            $marcaId,
            $datos['nombre'],
            $datos['ciudad'] !== '' ? $datos['ciudad'] : 'Medellín',
            $datos['contacto'] !== '' ? $datos['contacto'] : null,
            $datos['telefono'] !== '' ? $datos['telefono'] : null,
        ]);

        return (int) BaseDatos::conexion()->lastInsertId();
    }

    /**
     * Actualiza uno propio.
     *
     * Los talleres semilla (marca_id NULL) NO se editan: los ve todo el
     * mundo, así que dejar que una marca los cambie le cambiaría la
     * agenda a las demás.
     */
    public function actualizar(int $marcaId, int $id, array $datos): bool
    {
        $sql = 'UPDATE talleres
                   SET nombre = ?, ciudad = ?, contacto = ?, telefono = ?
                 WHERE id = ? AND marca_id = ?';

        $st = BaseDatos::consultar($sql, [
            $datos['nombre'],
            $datos['ciudad'] !== '' ? $datos['ciudad'] : 'Medellín',
            $datos['contacto'] !== '' ? $datos['contacto'] : null,
            $datos['telefono'] !== '' ? $datos['telefono'] : null,
            $id,
            $marcaId,
        ]);

        return $st->rowCount() > 0;
    }

    /**
     * Borra uno propio, si no tiene producciones colgando.
     *
     * Borrar un taller con historial destruiría la trazabilidad de una
     * calibración: la pantalla de dispersión tiene que poder decir en qué
     * taller se hizo cada producción. Por eso se comprueba antes.
     */
    public function eliminar(int $marcaId, int $id): bool
    {
        if ($this->tieneProducciones($id)) {
            return false;
        }

        $st = BaseDatos::consultar(
            'DELETE FROM talleres WHERE id = ? AND marca_id = ?',
            [$id, $marcaId]
        );

        return $st->rowCount() > 0;
    }

    public function tieneProducciones(int $tallerId): bool
    {
        $fila = BaseDatos::consultar(
            'SELECT COUNT(*) AS n FROM producciones WHERE taller_id = ?',
            [$tallerId]
        )->fetch();

        return (int) ($fila['n'] ?? 0) > 0;
    }

    /**
     * Pone los tipos en su sitio y traduce el histórico a una frase.
     *
     * @param array<string, mixed> $f
     * @return array<string, mixed>
     */
    private function normalizar(array $f): array
    {
        $entregadas = (int) ($f['entregadas'] ?? 0);
        $tarde      = (int) ($f['tarde'] ?? 0);

        return [
            'id'           => (int) $f['id'],
            'marca_id'     => $f['marca_id'] === null ? null : (int) $f['marca_id'],
            'propio'       => $f['marca_id'] !== null,
            'nombre'       => (string) $f['nombre'],
            'ciudad'       => (string) $f['ciudad'],
            'contacto'     => $f['contacto'] !== null ? (string) $f['contacto'] : '',
            'telefono'     => $f['telefono'] !== null ? (string) $f['telefono'] : '',
            'producciones' => (int) ($f['producciones'] ?? 0),
            'entregadas'   => $entregadas,
            'tarde'        => $tarde,
            'ultima'       => $f['ultima'] ?? null,
            'puntualidad'  => $this->puntualidad($entregadas, $tarde),
        ];
    }

    /**
     * El histórico dicho en una frase, sin nota y sin estrellas.
     *
     * Con menos de dos entregas no se dice nada: una entrega no distingue
     * una costumbre de una casualidad, que es la misma regla que gobierna
     * la calibración.
     */
    private function puntualidad(int $entregadas, int $tarde): ?string
    {
        if ($entregadas < 2) {
            return null;
        }

        if ($tarde === 0) {
            return "entregó a tiempo las {$entregadas} veces";
        }

        return "entregó tarde en {$tarde} de {$entregadas} producciones";
    }
}
