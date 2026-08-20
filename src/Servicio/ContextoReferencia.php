<?php

declare(strict_types=1);

namespace Trazo\Servicio;

use Trazo\Motor\Escalador;
use Trazo\Motor\MotorConsumo;
use Trazo\Motor\MotorCostos;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Motor\Proceso;
use Trazo\Nucleo\BaseDatos;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Repositorio\RepositorioInsumos;
use Trazo\Repositorio\RepositorioReferencias;

/**
 * Reúne todo lo que una referencia necesita para ser calculada.
 *
 * Existe porque armar el contexto —piezas, medidas escaladas por talla,
 * anchos de rollo, insumos resueltos contra los precios de la marca,
 * procesos y margen— son unas cuarenta líneas que tanto el configurador
 * como la pantalla de resultados y la ficha técnica necesitan idénticas.
 * Repetirlas sería garantizar que en algún momento dejen de coincidir.
 *
 * Los motores siguen sin saber que existe una base de datos: esta clase
 * traduce filas a los objetos que ellos entienden, y nada más.
 */
final class ContextoReferencia
{
    /** @var array<string, mixed> */
    public readonly array $referencia;

    /** @var array<string, mixed> */
    private array $piezas;

    /** @var array<string, float> */
    private array $medidasBase;

    /** @var array<int, array<string, mixed>> */
    private array $escalado;

    /** @var array<string, int> */
    private array $curva;

    /** Cierto cuando la referencia todavía no tiene curva de tallas. */
    public readonly bool $curvaVacia;

    /** Los factores se consultan varias veces por petición: se memorizan. */
    private ?array $factoresCache = null;

    /** @var array<string, \Trazo\Dominio\InsumoResuelto> rol => tela */
    private array $telas;

    /** @var array<int, \Trazo\Dominio\InsumoResuelto> */
    private array $insumosNoTela;

    /** @var array<int, float> insumo_id => cantidad por prenda */
    private array $cantidades;

    /** @var array<int, array<string, mixed>> */
    private array $procesos;

    private function __construct(
        array $referencia,
        array $piezas,
        array $medidasBase,
        array $escalado,
        array $curva,
        bool $curvaVacia,
        array $telas,
        array $insumosNoTela,
        array $cantidades,
        array $procesos,
    ) {
        $this->referencia    = $referencia;
        $this->piezas        = $piezas;
        $this->medidasBase   = $medidasBase;
        $this->escalado      = $escalado;
        $this->curva         = $curva;
        $this->curvaVacia    = $curvaVacia;
        $this->telas         = $telas;
        $this->insumosNoTela = $insumosNoTela;
        $this->cantidades    = $cantidades;
        $this->procesos      = $procesos;
    }

    /**
     * Carga el contexto de una referencia de una marca.
     * Devuelve null si la referencia no existe o no es de esa marca.
     */
    public static function cargar(
        int $marcaId,
        int $referenciaId,
        ?RepositorioReferencias $repoReferencias = null,
        ?RepositorioCatalogo $repoCatalogo = null,
        ?RepositorioInsumos $repoInsumos = null,
    ): ?self {
        $repoReferencias ??= new RepositorioReferencias();
        $repoCatalogo    ??= new RepositorioCatalogo();
        $repoInsumos     ??= new RepositorioInsumos();

        $referencia = $repoReferencias->buscar($marcaId, $referenciaId);

        if ($referencia === null) {
            return null;
        }

        $tipoPrendaId = (int) $referencia['tipo_prenda_id'];

        $curva  = $repoReferencias->curva($referenciaId);
        $vacia  = array_sum($curva) === 0;

        // Con la curva en cero el configurador seguiría siendo útil, así
        // que se calcula sobre una unidad de la talla base. Ver un número
        // desde el primer momento importa más que exigir que se defina la
        // curva antes de poder tocar nada.
        if ($vacia) {
            $curva = [(string) $referencia['talla_base'] => 1];
        }

        $telasRef   = $repoReferencias->telas($referenciaId);
        $cantidades = $repoReferencias->insumos($referenciaId);

        $resueltos = $repoInsumos->porIds(
            $marcaId,
            array_merge(array_values($telasRef), array_keys($cantidades))
        );

        $telas = [];

        foreach ($telasRef as $rol => $insumoId) {
            if (isset($resueltos[$insumoId])) {
                $telas[(string) $rol] = $resueltos[$insumoId];
            }
        }

        $insumosNoTela = [];

        foreach (array_keys($cantidades) as $insumoId) {
            if (isset($resueltos[$insumoId])) {
                $insumosNoTela[$insumoId] = $resueltos[$insumoId];
            }
        }

        return new self(
            $referencia,
            $repoCatalogo->piezas($tipoPrendaId),
            array_map('floatval', BaseDatos::json($referencia['medidas'])),
            $repoCatalogo->escalado($tipoPrendaId),
            $curva,
            $vacia,
            $telas,
            $insumosNoTela,
            $cantidades,
            $repoReferencias->procesos($referenciaId),
        );
    }

    // -----------------------------------------------------------------
    // Datos del catálogo
    // -----------------------------------------------------------------

    /** @return array<string, mixed> */
    public function piezas(): array
    {
        return $this->piezas;
    }

    /** @return array<string, float> */
    public function medidasBase(): array
    {
        return $this->medidasBase;
    }

    /** @return array<int, string> */
    public function roles(): array
    {
        $roles = [];

        foreach (($this->piezas['piezas'] ?? []) as $pieza) {
            $rol = (string) ($pieza['tela'] ?? 'principal');

            if (!in_array($rol, $roles, true)) {
                $roles[] = $rol;
            }
        }

        return $roles;
    }

    /** @return array<string, int> */
    public function curva(): array
    {
        return $this->curva;
    }

    public function unidadesTotales(): int
    {
        return (int) array_sum($this->curva);
    }

    /** Tallas del lote, en orden, con su cantidad. @return array<int, array{talla: string, cantidad: int}> */
    public function tallasDelLote(): array
    {
        $lista = [];

        foreach ($this->escalado as $fila) {
            $talla = (string) $fila['talla'];

            if (($this->curva[$talla] ?? 0) > 0) {
                $lista[] = ['talla' => $talla, 'cantidad' => (int) $this->curva[$talla]];
            }
        }

        return $lista;
    }

    /**
     * Incrementos de una medida por talla, respecto de la talla base.
     *
     * @return array<string, float>
     */
    public function deltasDe(string $medida): array
    {
        $deltas = [];

        foreach ($this->escalado as $fila) {
            $todos = BaseDatos::json($fila['deltas']);
            $deltas[(string) $fila['talla']] = (float) ($todos[$medida] ?? 0);
        }

        return $deltas;
    }

    /**
     * Medidas escaladas de cada talla del lote.
     *
     * @param array<string, float>|null $medidasBase Para simular otras medidas
     * @return array<string, array<string, float>>
     */
    public function medidasPorTalla(?array $medidasBase = null): array
    {
        $base   = $medidasBase ?? $this->medidasBase;
        $porTalla = [];

        foreach ($this->escalado as $fila) {
            $talla = (string) $fila['talla'];

            if (($this->curva[$talla] ?? 0) <= 0) {
                continue;
            }

            $porTalla[$talla] = Escalador::aplicar(
                $base,
                array_map('floatval', BaseDatos::json($fila['deltas']))
            );
        }

        return $porTalla;
    }

    // -----------------------------------------------------------------
    // Objetos para los motores
    // -----------------------------------------------------------------

    /**
     * Condiciones del tendido de cada rol de tela.
     *
     * Por defecto vienen YA CALIBRADAS con el histórico de producciones
     * de ese tipo de prenda y esa tela. Es el sentido del proyecto: una
     * estimación que no aprende de lo que pasó en el taller es una
     * calculadora, no un sistema.
     *
     * Pasar calibrado: false devuelve la geometría cruda. Se usa al abrir
     * una producción, para congelar la línea base contra la que después
     * se medirá el consumo real.
     *
     * @throws \RuntimeException si algún rol no tiene tela asignada
     * @return array<string, ParametrosTrazo>
     */
    public function parametrosPorRol(bool $calibrado = true): array
    {
        $factores   = $calibrado ? $this->factoresPorRol() : [];
        $parametros = [];

        foreach ($this->roles() as $rol) {
            if (!isset($this->telas[$rol])) {
                throw new \RuntimeException(
                    "Falta elegir la tela «{$rol}». Sin su ancho de rollo no se puede calcular el trazo."
                );
            }

            $ancho = $this->telas[$rol]->anchoTelaCm();

            if ($ancho === null || $ancho <= 0) {
                throw new \RuntimeException(
                    "La tela «{$rol}» no tiene ancho de rollo declarado."
                );
            }

            $parametros[$rol] = new ParametrosTrazo(
                anchoTelaCm: $ancho,
                eficienciaCorte: (float) $this->referencia['eficiencia_corte'],
                mermaPct: (float) $this->referencia['merma_pct'],
                factorCalibracion: (float) ($factores[$rol]['factor'] ?? 1.0),
            );
        }

        return $parametros;
    }

    /**
     * Qué insumo surte cada rol de tela.
     *
     * @return array<string, int> rol => insumo_id
     */
    public function rolesConInsumo(): array
    {
        $mapa = [];

        foreach ($this->roles() as $rol) {
            if (isset($this->telas[$rol])) {
                $mapa[$rol] = $this->telas[$rol]->id();
            }
        }

        return $mapa;
    }

    /**
     * Ajuste aprendido para cada tela, con la evidencia que lo sostiene.
     *
     * La interfaz tiene que DECLARAR el ajuste, no aplicarlo en silencio:
     * si el sistema corrige un número por su cuenta, el usuario tiene
     * derecho a saber sobre qué evidencia lo hizo.
     *
     * @return array<string, array<string, mixed>>
     */
    public function factoresPorRol(): array
    {
        if ($this->factoresCache !== null) {
            return $this->factoresCache;
        }

        $servicio = ServicioCalibracion::porDefecto();
        $tipoId   = (int) $this->referencia['tipo_prenda_id'];
        $factores = [];

        foreach ($this->rolesConInsumo() as $rol => $insumoId) {
            $factores[$rol] = $servicio->resumen($tipoId, $insumoId);
        }

        return $this->factoresCache = $factores;
    }

    /** ¿Alguna de las telas tiene ya un ajuste aplicado? */
    public function estaCalibrada(): bool
    {
        foreach ($this->factoresPorRol() as $datos) {
            if ($datos['calibrado']) {
                return true;
            }
        }

        return false;
    }

    public function faltanTelas(): bool
    {
        foreach ($this->roles() as $rol) {
            if (!isset($this->telas[$rol]) || ($this->telas[$rol]->anchoTelaCm() ?? 0) <= 0) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, float>|null $medidas */
    public function motorConsumo(?array $medidas = null): MotorConsumo
    {
        return MotorConsumo::desdeDefinicion($this->piezas, $medidas ?? $this->medidasBase);
    }

    public function motorCostos(): MotorCostos
    {
        $insumos = [];

        foreach ($this->telas as $rol => $tela) {
            $insumos[] = $tela->aInsumoCosteable(rolTela: $rol);
        }

        foreach ($this->insumosNoTela as $insumoId => $insumo) {
            $insumos[] = $insumo->aInsumoCosteable($this->cantidades[$insumoId] ?? 1.0);
        }

        $procesos = array_map(
            static fn (array $p): Proceso => new Proceso(
                (string) $p['nombre'],
                (float) $p['costo_unitario'],
                $p['especificacion'] !== null ? (string) $p['especificacion'] : null,
            ),
            $this->procesos
        );

        return new MotorCostos(
            $insumos,
            $procesos,
            (float) $this->referencia['margen_objetivo_pct']
        );
    }

    /** Nombre de la tela de un rol, para mostrarlo en la interfaz. */
    public function nombreTela(string $rol): string
    {
        return isset($this->telas[$rol]) ? $this->telas[$rol]->nombre() : '—';
    }

    public function anchoTela(string $rol): ?float
    {
        return isset($this->telas[$rol]) ? $this->telas[$rol]->anchoTelaCm() : null;
    }

    public function composicionTela(string $rol): ?string
    {
        return isset($this->telas[$rol]) ? $this->telas[$rol]->composicion() : null;
    }

    public function gramajeTela(string $rol): ?float
    {
        return isset($this->telas[$rol]) ? $this->telas[$rol]->gramajeGM2() : null;
    }

    /**
     * Insumos tal como van en la ficha técnica: qué es, cuánto lleva cada
     * prenda y su especificación. SIN precios: la ficha va al taller para
     * que cotice, no es un extracto de la estructura de costos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function insumosParaFicha(): array
    {
        $lista = [];

        foreach ($this->insumosNoTela as $insumoId => $insumo) {
            $lista[] = [
                'nombre'      => $insumo->nombre(),
                'categoria'   => $insumo->categoria(),
                'cantidad'    => $this->cantidades[$insumoId] ?? 1.0,
                'composicion' => $insumo->composicion(),
            ];
        }

        return $lista;
    }

    /** @return array<int, array<string, mixed>> */
    public function procesosParaFicha(): array
    {
        return array_map(
            static fn (array $p): array => [
                'nombre'         => $p['nombre'],
                'especificacion' => $p['especificacion'],
            ],
            $this->procesos
        );
    }
}
