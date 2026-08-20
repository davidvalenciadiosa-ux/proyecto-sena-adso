<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\BaseDatos;
use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Repositorio\RepositorioInsumos;
use Trazo\Repositorio\RepositorioReferencias;
use Trazo\Servicio\ContextoReferencia;

/**
 * CRUD de referencias.
 */
final class ControladorReferencias
{
    public function __construct(
        private readonly RepositorioReferencias $referencias = new RepositorioReferencias(),
        private readonly RepositorioCatalogo $catalogo = new RepositorioCatalogo(),
        private readonly RepositorioInsumos $insumos = new RepositorioInsumos(),
    ) {
    }

    public function lista(): void
    {
        $marcaId = Sesion::marcaId();

        Vista::render('referencias/lista', [
            'referencias'  => $this->referencias->listar($marcaId),
            'tiposPrenda'  => $this->catalogo->tiposPrenda(),
            'procedencia'  => $this->insumos->resumenProcedencia($marcaId),
        ], 'Mis referencias · TRAZO');
    }

    public function crear(): void
    {
        Csrf::exigir();

        $nombre       = trim((string) ($_POST['nombre'] ?? ''));
        $codigo       = trim((string) ($_POST['codigo'] ?? ''));
        $tipoPrendaId = (int) ($_POST['tipo_prenda_id'] ?? 0);

        if ($nombre === '' || $tipoPrendaId <= 0) {
            Sesion::mensaje('Escribe un nombre y elige un tipo de prenda.', 'error');
            Enrutador::redirigir('referencias');
        }

        try {
            $id = $this->referencias->crear(Sesion::marcaId(), $nombre, $tipoPrendaId, $codigo);
        } catch (\Throwable $e) {
            Sesion::mensaje('No se pudo crear la referencia: ' . $e->getMessage(), 'error');
            Enrutador::redirigir('referencias');
        }

        Sesion::mensaje('Referencia creada. Ahora ajusta sus medidas e insumos.');
        Enrutador::redirigir('referencias/editar', ['id' => $id]);
    }

    public function editar(): void
    {
        $marcaId = Sesion::marcaId();
        $id      = (int) ($_GET['id'] ?? 0);

        // La búsqueda va filtrada por marca: cambiar el id en la URL no
        // sirve para ver la referencia de otra marca.
        $referencia = $this->referencias->buscar($marcaId, $id);

        if ($referencia === null) {
            http_response_code(404);
            Vista::render('error', [
                'codigo'  => 404,
                'mensaje' => 'Esa referencia no existe o no es de tu marca.',
            ], 'No encontrada · TRAZO');

            return;
        }

        $tipoPrendaId = (int) $referencia['tipo_prenda_id'];

        Vista::render('referencias/editar', [
            'referencia'   => $referencia,
            'medidas'      => array_map('floatval', BaseDatos::json($referencia['medidas'])),
            'medidasBase'  => $this->catalogo->medidasBase($tipoPrendaId),
            'roles'        => $this->catalogo->rolesDeTela($tipoPrendaId),
            'escalado'     => $this->catalogo->escalado($tipoPrendaId),
            'telas'        => $this->referencias->telas($id),
            'insumosSel'   => $this->referencias->insumos($id),
            'procesos'     => $this->referencias->procesos($id),
            'curva'        => $this->referencias->curva($id),
            'catalogoTelas'   => $this->insumos->telas($marcaId),
            'catalogoInsumos' => array_filter(
                $this->insumos->todos($marcaId),
                static fn ($i): bool => !$i->esTela()
            ),
        ], $referencia['nombre'] . ' · TRAZO');
    }

    /**
     * Configurador: sliders de medidas con recálculo en vivo.
     *
     * Los umbrales se calculan AQUÍ, una sola vez al cargar la página, y
     * no en cada movimiento del control. Dependen del ancho del rollo y
     * de la geometría de las piezas, no del valor actual de la medida:
     * son fijos mientras no se cambie la tela.
     *
     * Que sean fijos es justo lo que se busca. Una marca que se queda
     * quieta en el riel se lee como información —«ahí hay un borde»—,
     * mientras que un mensaje que aparece de golpe se lee como error.
     * El usuario tiene que ver el borde ANTES de cruzarlo.
     */
    public function configurador(): void
    {
        $marcaId = Sesion::marcaId();
        $id      = (int) ($_GET['id'] ?? 0);

        $contexto = ContextoReferencia::cargar($marcaId, $id);

        if ($contexto === null) {
            http_response_code(404);
            Vista::render('error', [
                'codigo'  => 404,
                'mensaje' => 'Esa referencia no existe o no es de tu marca.',
            ], 'No encontrada · TRAZO');

            return;
        }

        $faltanTelas = $contexto->faltanTelas();

        Vista::render('referencias/configurador', [
            'referencia'  => $contexto->referencia,
            'contexto'    => $contexto,
            'faltanTelas' => $faltanTelas,
            'controles'   => $faltanTelas ? [] : $this->controlesDeMedida($contexto),
        ], 'Configurador · ' . $contexto->referencia['nombre'] . ' · TRAZO');
    }

    /**
     * Arma un control por cada medida, con su rango y sus umbrales.
     *
     * Un mismo umbral cae en un punto distinto de la escala según la
     * talla: si la XL lleva +6 cm de pecho, cruza el borde 6 cm antes que
     * la M en términos de la medida base que el usuario manipula. Por eso
     * se recorre cada talla del lote y se traduce el resultado a la
     * medida base.
     *
     * @return array<int, array<string, mixed>>
     */
    private function controlesDeMedida(ContextoReferencia $contexto): array
    {
        $parametros      = $contexto->parametrosPorRol();
        $medidasBase     = $contexto->medidasBase();
        $medidasPorTalla = $contexto->medidasPorTalla();

        $controles = [];

        foreach ($medidasBase as $medida => $valor) {
            // Rango del control: ±25 % alrededor del valor actual, con
            // resolución de un milímetro. La resolución importa: el
            // aprendizaje del proyecto es que dos milímetros cambian el
            // consumo, y con pasos de medio centímetro no se vería.
            $min = max(1.0, round($valor * 0.75, 1));
            $max = round($valor * 1.25, 1);

            if ($max <= $min) {
                $max = $min + 1.0;
            }

            $crudas = [];

            foreach ($contexto->deltasDe($medida) as $talla => $delta) {
                if (!isset($medidasPorTalla[$talla])) {
                    continue; // Talla que no está en el lote.
                }

                $umbrales = $contexto
                    ->motorConsumo($medidasPorTalla[$talla])
                    ->umbralesDeMedida($medida, $parametros, $min + $delta, $max + $delta);

                foreach ($umbrales as $umbral) {
                    $crudas[] = [
                        // Traducido a la medida base, que es la que el
                        // usuario mueve.
                        'valor' => round($umbral['medida_cm'] - $delta, 1),
                        'de'    => $umbral['piezas_antes'],
                        'a'     => $umbral['piezas_despues'],
                        'pieza' => $umbral['pieza_nombre'],
                        'talla' => $talla,
                    ];
                }
            }

            $controles[] = [
                'medida' => $medida,
                'valor'  => $valor,
                'min'    => $min,
                'max'    => $max,
                'paso'   => 0.1,
                'marcas' => $this->prepararMarcas($crudas, $min, $max),
            ];
        }

        return $controles;
    }

    /**
     * Pantalla de resultados.
     *
     * ORDEN DELIBERADO: la curva de escala va ARRIBA, antes del desglose
     * por talla. Es lo único de toda la pantalla que le enseña algo nuevo
     * a alguien que ya cree saber cuánto cuesta su prenda. El desglose
     * confirma; la curva revela. Lo que revela va primero.
     */
    public function resultados(): void
    {
        $marcaId   = Sesion::marcaId();
        $id        = (int) ($_GET['id'] ?? 0);
        $extendida = ($_GET['extender'] ?? '') === '1';

        $contexto = ContextoReferencia::cargar($marcaId, $id);

        if ($contexto === null) {
            http_response_code(404);
            Vista::render('error', [
                'codigo'  => 404,
                'mensaje' => 'Esa referencia no existe o no es de tu marca.',
            ], 'No encontrada · TRAZO');

            return;
        }

        $error = null;
        $costeo = null;
        $curva  = [];

        try {
            $motor      = $contexto->motorCostos();
            $parametros = $contexto->parametrosPorRol();
            $medidas    = $contexto->medidasPorTalla();

            $costeo = $motor->calcular(
                $contexto->piezas(),
                $medidas,
                $contexto->curva(),
                $parametros
            );

            $curva = $motor->curvaDeEscala(
                $contexto->piezas(),
                $medidas,
                $contexto->curva(),
                $parametros,
                null,
                $extendida
            );
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        Vista::render('referencias/resultados', [
            'referencia' => $contexto->referencia,
            'contexto'   => $contexto,
            'costeo'     => $costeo,
            'curva'      => $curva,
            'extendida'  => $extendida,
            'error'      => $error,
        ], 'Resultados · ' . $contexto->referencia['nombre'] . ' · TRAZO');
    }

    /**
     * Deja las marcas listas para dibujarse en el riel.
     *
     * Hace dos cosas que no son cosméticas:
     *
     * FUSIONA las que caen en el mismo punto. El delantero y la espalda
     * tienen el mismo ancho, así que cruzan a la vez: dibujar dos rayas
     * idénticas superpuestas no aporta nada y duplica el ruido visual.
     * Se dibuja una y el detalle enumera las piezas.
     *
     * DECIDE QUÉ ETIQUETA SE VE. Cuando cuatro tallas cruzan con un
     * centímetro de diferencia, las etiquetas se encabalgan y quedan
     * ilegibles. Las rayas se conservan todas —esa densidad es
     * información, dice que ahí hay una zona sensible— pero solo se
     * rotula la que tiene espacio. El resto se lee al tocarla.
     *
     * @param array<int, array<string, mixed>> $crudas
     * @return array<int, array<string, mixed>>
     */
    private function prepararMarcas(array $crudas, float $min, float $max): array
    {
        if ($crudas === []) {
            return [];
        }

        // --- Fusión por punto y transición ---------------------------
        $fusionadas = [];

        foreach ($crudas as $marca) {
            $clave = $marca['valor'] . '|' . $marca['de'] . '|' . $marca['a'];

            if (!isset($fusionadas[$clave])) {
                $fusionadas[$clave] = [
                    'valor'  => $marca['valor'],
                    'de'     => $marca['de'],
                    'a'      => $marca['a'],
                    'piezas' => [],
                    'tallas' => [],
                ];
            }

            $fusionadas[$clave]['piezas'][] = $marca['pieza'];
            $fusionadas[$clave]['tallas'][] = $marca['talla'];
        }

        $marcas = array_values($fusionadas);
        usort($marcas, static fn (array $a, array $b): int => $a['valor'] <=> $b['valor']);

        // --- Posición y visibilidad de la etiqueta -------------------
        $rango = $max - $min;

        // Separación mínima entre etiquetas, en porcentaje del riel. Por
        // debajo de esto los textos se tocan en una pantalla de celular.
        $separacionMinima = 11.0;
        $ultimaEtiqueta   = -100.0;

        foreach ($marcas as $i => $marca) {
            $posicion = $rango > 0
                ? max(0.0, min(100.0, (($marca['valor'] - $min) / $rango) * 100))
                : 0.0;

            $conEtiqueta = ($posicion - $ultimaEtiqueta) >= $separacionMinima;

            if ($conEtiqueta) {
                $ultimaEtiqueta = $posicion;
            }

            $marcas[$i]['posicion']    = round($posicion, 4);
            $marcas[$i]['con_etiqueta'] = $conEtiqueta;
            $marcas[$i]['piezas']      = array_values(array_unique($marca['piezas']));
            $marcas[$i]['tallas']      = array_values(array_unique($marca['tallas']));
        }

        return $marcas;
    }

    public function guardar(): void
    {
        Csrf::exigir();

        $marcaId = Sesion::marcaId();
        $id      = (int) ($_POST['id'] ?? 0);

        $datos = [
            'nombre'              => (string) ($_POST['nombre'] ?? ''),
            'codigo'              => (string) ($_POST['codigo'] ?? ''),
            'talla_base'          => (string) ($_POST['talla_base'] ?? 'M'),
            'medidas'             => (array) ($_POST['medidas'] ?? []),
            'merma_pct'           => (float) ($_POST['merma_pct'] ?? 10),
            'margen_objetivo_pct' => (float) ($_POST['margen_objetivo_pct'] ?? 60),
            'eficiencia_corte'    => (float) ($_POST['eficiencia_corte'] ?? 0.85),
            'telas'               => (array) ($_POST['telas'] ?? []),
            'insumos'             => $this->insumosDelFormulario(),
            'procesos'            => (array) ($_POST['procesos'] ?? []),
            'curva'               => (array) ($_POST['curva'] ?? []),
        ];

        if (trim($datos['nombre']) === '') {
            Sesion::mensaje('La referencia necesita un nombre.', 'error');
            Enrutador::redirigir('referencias/editar', ['id' => $id]);
        }

        if ($datos['margen_objetivo_pct'] < 0 || $datos['margen_objetivo_pct'] >= 100) {
            Sesion::mensaje('El margen debe estar entre 0 % y 99 %.', 'error');
            Enrutador::redirigir('referencias/editar', ['id' => $id]);
        }

        if ($datos['eficiencia_corte'] <= 0 || $datos['eficiencia_corte'] > 1) {
            Sesion::mensaje('La eficiencia de corte debe estar entre 0 y 1.', 'error');
            Enrutador::redirigir('referencias/editar', ['id' => $id]);
        }

        try {
            $this->referencias->guardar($marcaId, $id, $datos);
        } catch (\Throwable $e) {
            Sesion::mensaje('No se pudo guardar: ' . $e->getMessage(), 'error');
            Enrutador::redirigir('referencias/editar', ['id' => $id]);
        }

        Sesion::mensaje('Cambios guardados.');
        Enrutador::redirigir('referencias/editar', ['id' => $id]);
    }

    public function eliminar(): void
    {
        Csrf::exigir();

        $id = (int) ($_POST['id'] ?? 0);
        $this->referencias->eliminar(Sesion::marcaId(), $id);

        Sesion::mensaje('Referencia eliminada.');
        Enrutador::redirigir('referencias');
    }

    /**
     * Combina las casillas marcadas con sus cantidades.
     * Un insumo cuenta solo si está marcado Y tiene cantidad positiva.
     *
     * @return array<int, float>
     */
    private function insumosDelFormulario(): array
    {
        $marcados   = array_map('intval', (array) ($_POST['insumo_activo'] ?? []));
        $cantidades = (array) ($_POST['insumo_cantidad'] ?? []);

        $resultado = [];

        foreach ($marcados as $insumoId) {
            $cantidad = (float) ($cantidades[$insumoId] ?? 1);

            if ($cantidad > 0) {
                $resultado[$insumoId] = $cantidad;
            }
        }

        return $resultado;
    }
}
