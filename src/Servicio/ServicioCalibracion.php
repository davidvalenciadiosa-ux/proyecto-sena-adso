<?php

declare(strict_types=1);

namespace Trazo\Servicio;

use Trazo\Motor\Calibracion;
use Trazo\Motor\ExcepcionCosto;
use Trazo\Motor\MotorCalibracion;
use Trazo\Nucleo\BaseDatos;

/**
 * Conecta el histórico de producciones con el motor de calibración.
 *
 * El motor (fase 2) es aritmética pura y no sabe que existe una base de
 * datos. Este servicio le da de comer: lee las observaciones reales,
 * las pasa por el motor y guarda el resultado.
 *
 * ---------------------------------------------------------------------
 * SE RECALCULA DESDE CERO, SIEMPRE
 * ---------------------------------------------------------------------
 * Cada vez que entra una observación nueva no se actualiza el promedio
 * de forma incremental: se vuelve a leer todo el histórico y se
 * reconstruye. Es más caro y es correcto. Permite corregir un consumo
 * mal digitado, o excluir una muestra atípica, y que el factor se
 * arregle solo — con un promedio incremental el error quedaría dentro
 * para siempre.
 *
 * Son unas pocas decenas de filas por par (tipo de prenda, insumo). El
 * costo de recalcular es irrelevante frente a la propiedad que da.
 */
final class ServicioCalibracion
{
    public function __construct(
        private readonly MotorCalibracion $motor = new MotorCalibracion(2, 0.70, 1.50),
    ) {
    }

    public static function porDefecto(): self
    {
        return new self(MotorCalibracion::porDefecto());
    }

    public function motor(): MotorCalibracion
    {
        return $this->motor;
    }

    /**
     * Observaciones crudas de un par (tipo de prenda, insumo).
     *
     * Cada fila trae de qué producción salió, con su taller y su fecha.
     * Eso es lo que permite que un aviso de dispersión apunte a la causa
     * en vez de informar un síntoma.
     *
     * @return array<int, array<string, mixed>>
     */
    public function observaciones(int $tipoPrendaId, int $insumoId, ?int $marcaId = null): array
    {
        $sql = "SELECT pc.id, pc.produccion_id, pc.rol,
                       pc.consumo_estimado_base_m AS base,
                       pc.consumo_real_m          AS real_m,
                       pc.incluida_en_calibracion AS incluida,
                       pc.motivo_exclusion,
                       p.fecha_entregada, p.fecha_pactada,
                       COALESCE(t.nombre, p.taller_nombre) AS taller,
                       p.unidades_planeadas,
                       r.nombre AS referencia_nombre, r.marca_id
                  FROM produccion_consumos pc
                  JOIN producciones p ON p.id = pc.produccion_id
                  JOIN referencias  r ON r.id = p.referencia_id
                  LEFT JOIN talleres t ON t.id = p.taller_id
                 WHERE p.tipo_prenda_id = ?
                   AND pc.insumo_id = ?
                   AND pc.consumo_real_m IS NOT NULL
                   AND pc.consumo_estimado_base_m > 0
                   AND p.estado = 'entregada'";

        $par = [$tipoPrendaId, $insumoId];

        if ($marcaId !== null) {
            $sql .= ' AND r.marca_id = ?';
            $par[] = $marcaId;
        }

        $filas = BaseDatos::filas($sql . ' ORDER BY p.fecha_entregada, pc.id', $par);

        foreach ($filas as $i => $fila) {
            $filas[$i]['factor'] = round((float) $fila['real_m'] / (float) $fila['base'], 4);
            $filas[$i]['atipica'] = $this->motor->esAtipica($filas[$i]['factor']);
        }

        return $filas;
    }

    /**
     * Reconstruye la calibración de un par y la persiste.
     *
     * Las muestras marcadas como excluidas y las atípicas quedan fuera
     * del promedio pero NO se borran: siguen en el histórico, visibles,
     * con su motivo.
     */
    public function recalcular(int $tipoPrendaId, int $insumoId): Calibracion
    {
        $observaciones = $this->observaciones($tipoPrendaId, $insumoId);

        $factores = [];

        foreach ($observaciones as $obs) {
            if ((int) $obs['incluida'] === 1 && !$obs['atipica']) {
                $factores[] = (float) $obs['factor'];
            }
        }

        $calibracion = $this->motor->recalcular($factores);

        BaseDatos::consultar(
            'INSERT INTO calibraciones
                (tipo_prenda_id, insumo_id, factor_ajuste, suma_factores, muestras, factor_min, factor_max)
             VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
                factor_ajuste = VALUES(factor_ajuste),
                suma_factores = VALUES(suma_factores),
                muestras      = VALUES(muestras),
                factor_min    = VALUES(factor_min),
                factor_max    = VALUES(factor_max)',
            [
                $tipoPrendaId,
                $insumoId,
                round($calibracion->factorAjuste, 4),
                round($calibracion->sumaFactores, 4),
                $calibracion->muestras,
                $calibracion->factorMin !== null ? round($calibracion->factorMin, 4) : null,
                $calibracion->factorMax !== null ? round($calibracion->factorMax, 4) : null,
            ]
        );

        return $calibracion;
    }

    /** Recalcula todos los pares que tocó una producción recién cerrada. */
    public function recalcularProduccion(int $produccionId): void
    {
        $filas = BaseDatos::filas(
            'SELECT p.tipo_prenda_id, pc.insumo_id
               FROM produccion_consumos pc
               JOIN producciones p ON p.id = pc.produccion_id
              WHERE pc.produccion_id = ? AND pc.consumo_real_m IS NOT NULL',
            [$produccionId]
        );

        foreach ($filas as $fila) {
            $this->recalcular((int) $fila['tipo_prenda_id'], (int) $fila['insumo_id']);
        }
    }

    /** Estado guardado de un par. */
    public function estado(int $tipoPrendaId, int $insumoId): Calibracion
    {
        $fila = BaseDatos::fila(
            'SELECT factor_ajuste, suma_factores, muestras, factor_min, factor_max
               FROM calibraciones WHERE tipo_prenda_id = ? AND insumo_id = ?',
            [$tipoPrendaId, $insumoId]
        );

        if ($fila === null) {
            return Calibracion::vacia();
        }

        return new Calibracion(
            (float) $fila['factor_ajuste'],
            (int) $fila['muestras'],
            (float) $fila['suma_factores'],
            $fila['factor_min'] !== null ? (float) $fila['factor_min'] : null,
            $fila['factor_max'] !== null ? (float) $fila['factor_max'] : null,
        );
    }

    /**
     * Todo lo que la interfaz necesita saber sobre un par.
     *
     * @return array{
     *   factor: float, muestras: int, calibrado: bool,
     *   descripcion: string|null, dispersion: string|null,
     *   extremos: array<string, mixed>|null
     * }
     */
    public function resumen(int $tipoPrendaId, int $insumoId): array
    {
        $calibracion = $this->estado($tipoPrendaId, $insumoId);
        $dispersion  = $this->motor->avisoDeDispersion($calibracion);

        return [
            'factor'      => $this->motor->factorAplicable($calibracion),
            'muestras'    => $calibracion->muestras,
            'calibrado'   => $this->motor->estaCalibrado($calibracion),
            'descripcion' => $this->motor->descripcion($calibracion),
            'dispersion'  => $dispersion,
            'extremos'    => $dispersion !== null
                ? $this->produccionesExtremas($tipoPrendaId, $insumoId)
                : null,
        ];
    }

    /**
     * De qué producciones concretas salieron el factor más bajo y el más alto.
     *
     * REQUISITO DE PRODUCTO, no un adorno: una dispersión grande casi
     * nunca significa que se midió mal. Significa que las muestras no son
     * comparables — dos telas distintas, dos talleres distintos, dos
     * formas de cortar. Un promedio con esa dispersión no hay que
     * ajustarlo, hay que investigarlo, y para investigarlo el usuario
     * tiene que poder ver CUÁLES fueron.
     *
     * @return array<string, mixed>|null
     */
    public function produccionesExtremas(int $tipoPrendaId, int $insumoId): ?array
    {
        $observaciones = array_values(array_filter(
            $this->observaciones($tipoPrendaId, $insumoId),
            static fn (array $o): bool => (int) $o['incluida'] === 1 && !$o['atipica']
        ));

        if (count($observaciones) < 2) {
            return null;
        }

        usort($observaciones, static fn (array $a, array $b): int => $a['factor'] <=> $b['factor']);

        return [
            'minima' => $observaciones[0],
            'maxima' => $observaciones[count($observaciones) - 1],
        ];
    }

    /**
     * Marca o desmarca una observación como incluida en el promedio, y
     * recalcula. Es la salida para una muestra que el usuario sabe que no
     * es comparable: se excluye con su motivo, no se borra.
     */
    public function excluir(int $consumoId, bool $excluida, ?string $motivo = null): void
    {
        BaseDatos::consultar(
            'UPDATE produccion_consumos
                SET incluida_en_calibracion = ?, motivo_exclusion = ?
              WHERE id = ?',
            [$excluida ? 0 : 1, $excluida ? $motivo : null, $consumoId]
        );

        $fila = BaseDatos::fila(
            'SELECT p.tipo_prenda_id, pc.insumo_id
               FROM produccion_consumos pc
               JOIN producciones p ON p.id = pc.produccion_id
              WHERE pc.id = ?',
            [$consumoId]
        );

        if ($fila !== null) {
            $this->recalcular((int) $fila['tipo_prenda_id'], (int) $fila['insumo_id']);
        }
    }

    /**
     * Valida una observación antes de aceptarla.
     * Devuelve null si está bien, o el motivo del rechazo.
     */
    public function revisar(float $base, float $real): ?string
    {
        try {
            $factor = $this->motor->factorObservado($base, $real);
        } catch (ExcepcionCosto $e) {
            return $e->getMessage();
        }

        if ($this->motor->esAtipica($factor)) {
            return sprintf(
                'Gastar %s m contra %s m estimados da un factor de %s. '
                . 'Casi siempre es un cero de más al digitar: revisa el número.',
                number_format($real, 1, ',', '.'),
                number_format($base, 1, ',', '.'),
                number_format($factor, 2, ',', '.')
            );
        }

        return null;
    }
}
