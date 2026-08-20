<?php

declare(strict_types=1);

namespace Trazo\Servicio;

use Trazo\Dominio\InsumoResuelto;
use Trazo\Motor\Escalador;
use Trazo\Motor\MotorConsumo;
use Trazo\Motor\MotorCostos;
use Trazo\Motor\ParametrosTrazo;
use Trazo\Motor\Proceso;
use Trazo\Nucleo\BaseDatos;
use Trazo\Repositorio\RepositorioCatalogo;
use Trazo\Repositorio\RepositorioInsumos;

/**
 * El diseñador público.
 *
 * ---------------------------------------------------------------------
 * QUÉ LO HACE DISTINTO DE TODOS LOS CONFIGURADORES DEL MERCADO
 * ---------------------------------------------------------------------
 * Los configuradores de ropa personalizada (Zakeke, PrintXpand,
 * Konfiwear y compañía) muestran una prenda preciosa en 3D y calculan el
 * precio con una TABLA DE RECARGOS: «bolsillo +$2.000», «manga larga
 * +$3.000». Son números que alguien escribió a mano una vez.
 *
 * Aquí no hay tabla de recargos. Cuando alguien elige «oversize», el
 * sistema no suma nada: reconstruye la prenda con 8 cm más de pecho,
 * vuelve a trazarla sobre el ancho real del rollo y calcula lo que esa
 * tela cuesta. Si ese cambio hace que el delantero deje de caber dos
 * veces a lo ancho, el precio salta — y salta la cantidad exacta.
 *
 * Por eso este servicio no calcula nada por su cuenta. Solo TRADUCE
 * elecciones en lenguaje llano a lo que los motores de las fases 1 y 2
 * ya saben hacer.
 */
final class Disenador
{
    /** @var array<string, mixed> */
    private array $catalogo;

    public function __construct(
        private readonly RepositorioCatalogo $repoCatalogo = new RepositorioCatalogo(),
        private readonly RepositorioInsumos $repoInsumos = new RepositorioInsumos(),
    ) {
        $this->catalogo = require TRAZO_RAIZ . '/config/disenador.php';
    }

    /** @return array<string, mixed> */
    public function catalogo(): array
    {
        return $this->catalogo;
    }

    /**
     * Elecciones por defecto: lo que ve alguien que acaba de entrar.
     *
     * @return array<string, mixed>
     */
    public function porDefecto(): array
    {
        $elecciones = [];

        foreach (['corte', 'largo', 'manga', 'bolsillo', 'decoracion', 'tela'] as $grupo) {
            $elecciones[$grupo] = $this->catalogo[$grupo]['defecto'];
        }

        $elecciones['cantidad'] = $this->catalogo['cantidad_defecto'];

        return $elecciones;
    }

    /**
     * Limpia lo que llega del navegador contra el catálogo.
     * Cualquier cosa que no esté en el catálogo se sustituye por el
     * valor por defecto: no hay forma de meter un valor inventado.
     *
     * @param array<string, mixed> $recibido
     * @return array<string, mixed>
     */
    public function sanear(array $recibido): array
    {
        $limpio = $this->porDefecto();

        foreach (['corte', 'largo', 'manga', 'bolsillo', 'decoracion'] as $grupo) {
            $valor = (string) ($recibido[$grupo] ?? '');

            if (isset($this->catalogo[$grupo]['opciones'][$valor])) {
                $limpio[$grupo] = $valor;
            }
        }

        $tela = (int) ($recibido['tela'] ?? 0);

        if (isset($this->catalogo['tela']['opciones'][$tela])) {
            $limpio['tela'] = $tela;
        }

        $cantidad = (int) ($recibido['cantidad'] ?? 0);

        if (in_array($cantidad, $this->catalogo['cantidades'], true)) {
            $limpio['cantidad'] = $cantidad;
        }

        return $limpio;
    }

    /**
     * Arma la prenda a partir de las elecciones.
     *
     * Devuelve las medidas y la lista de piezas que los motores
     * necesitan. Esta función es toda la traducción: de aquí en adelante
     * el sistema ya no sabe que alguien dijo «holgada».
     *
     * @param array<string, mixed> $elecciones
     * @return array{medidas: array<string, float>, piezas: array<string, mixed>}
     */
    public function armarPrenda(array $elecciones): array
    {
        $tipo    = $this->repoCatalogo->tipoPrenda(1);          // camiseta
        $medidas = $this->repoCatalogo->medidasBase(1);
        $piezas  = $this->repoCatalogo->piezas(1)['piezas'] ?? [];

        $quitar  = [];
        $añadir  = [];

        foreach (['corte', 'largo', 'manga', 'bolsillo'] as $grupo) {
            $opcion = $this->catalogo[$grupo]['opciones'][$elecciones[$grupo]] ?? null;

            if ($opcion === null) {
                continue;
            }

            foreach (($opcion['medidas'] ?? []) as $medida => $valor) {
                $medidas[$medida] = (float) $valor;
            }

            foreach (($opcion['sin_piezas'] ?? []) as $clave) {
                $quitar[] = $clave;
            }

            foreach (($opcion['piezas'] ?? []) as $pieza) {
                $añadir[] = $pieza;
            }
        }

        $piezas = array_values(array_filter(
            $piezas,
            static fn (array $p): bool => !in_array($p['clave'], $quitar, true)
        ));

        return [
            'medidas' => $medidas,
            'piezas'  => ['piezas' => array_merge($piezas, $añadir)],
        ];
    }

    /**
     * Reparte la cantidad total entre las tallas.
     *
     * El usuario no elige curva: nadie que quiera mandar a hacer
     * camisetas tiene una opinión sobre cuántas L pedir. Se usa una
     * distribución normal del mercado y se reparte el resto por el
     * método del resto mayor, para que el total sea exacto.
     *
     * @return array<string, int>
     */
    public function curvaDeTallas(int $cantidad): array
    {
        $proporciones = $this->catalogo['curva'];
        $curva  = [];
        $restos = [];
        $suma   = 0;

        foreach ($proporciones as $talla => $proporcion) {
            $exacto        = $cantidad * $proporcion;
            $curva[$talla] = (int) floor($exacto);
            $restos[$talla] = $exacto - floor($exacto);
            $suma         += $curva[$talla];
        }

        arsort($restos);

        foreach (array_keys($restos) as $talla) {
            if ($suma >= $cantidad) {
                break;
            }

            $curva[$talla]++;
            $suma++;
        }

        return array_filter($curva, static fn (int $c): bool => $c > 0);
    }

    /**
     * Calcula el precio de una configuración.
     *
     * Todo el trabajo lo hacen MotorConsumo y MotorCostos, que llevan
     * construidos desde la fase 1 y no saben nada de esta pantalla.
     *
     * @param array<string, mixed> $elecciones
     * @return array<string, mixed>
     */
    public function calcular(array $elecciones): array
    {
        $prenda   = $this->armarPrenda($elecciones);
        $cantidad = (int) $elecciones['cantidad'];
        $curva    = $this->curvaDeTallas($cantidad);

        // --- Tela e insumos, con precios reales del catálogo ----------
        $telaId  = (int) $elecciones['tela'];
        $ids     = array_merge([$telaId], array_keys($this->catalogo['siempre']));
        $decorId = $this->catalogo['decoracion']['opciones'][$elecciones['decoracion']]['insumo'] ?? null;

        if ($decorId !== null) {
            $ids[] = $decorId;
        }

        // marca_id 0: nadie ha confirmado ningún precio, así que TODO
        // sale marcado como estimado. Es lo honesto para una página
        // pública: son precios de referencia, no cotizaciones.
        $resueltos = $this->repoInsumos->porIds(0, $ids);

        if (!isset($resueltos[$telaId])) {
            throw new \RuntimeException('Esa tela ya no está disponible.');
        }

        $tela = $resueltos[$telaId];

        $insumos = [$tela->aInsumoCosteable(rolTela: 'principal')];

        foreach ($this->catalogo['siempre'] as $id => $porPrenda) {
            if (isset($resueltos[$id])) {
                $insumos[] = $resueltos[$id]->aInsumoCosteable((float) $porPrenda);
            }
        }

        if ($decorId !== null && isset($resueltos[$decorId])) {
            $insumos[] = $resueltos[$decorId]->aInsumoCosteable(1.0);
        }

        // --- Confección ----------------------------------------------
        $manoDeObra = $this->catalogo['confeccion']['base'];

        if ($elecciones['bolsillo'] === 'si') {
            $manoDeObra += $this->catalogo['confeccion']['bolsillo'];
        }

        if ($elecciones['manga'] === 'larga') {
            $manoDeObra += $this->catalogo['confeccion']['manga_larga'];
        }

        $procesos = [new Proceso('Confección', (float) $manoDeObra, 'Armado completo de la prenda')];

        // --- Los motores ---------------------------------------------
        $parametros = ['principal' => new ParametrosTrazo(
            anchoTelaCm: (float) $tela->anchoTelaCm(),
            eficienciaCorte: 0.85,
            mermaPct: 10.0,
        )];

        $medidasPorTalla = [];

        foreach ($this->repoCatalogo->deltasPorTalla(1) as $talla => $deltas) {
            if (isset($curva[$talla])) {
                $medidasPorTalla[$talla] = Escalador::aplicar($prenda['medidas'], $deltas);
            }
        }

        $motor = new MotorCostos($insumos, $procesos, (float) $this->catalogo['margen_pct']);
        $costeo = $motor->calcular($prenda['piezas'], $medidasPorTalla, $curva, $parametros);

        // --- Y la curva de escala, que es la lección del sistema ------
        $escala = $motor->curvaDeEscala(
            $prenda['piezas'], $medidasPorTalla, $curva, $parametros,
            $this->catalogo['cantidades']
        );

        return [
            'medidas'   => $prenda['medidas'],
            'piezas'    => array_map(
                static fn (array $p): string => (string) $p['clave'],
                $prenda['piezas']['piezas']
            ),
            'cantidad'  => $cantidad,
            'curva'     => $curva,
            'costeo'    => $costeo,
            'escala'    => $escala,
            'tela'      => $tela,
            'ancho_cm'  => (float) $tela->anchoTelaCm(),
        ];
    }

    /**
     * Detecta si la configuración está justo al borde de un salto de
     * consumo, y cuánto costaría cruzarlo.
     *
     * Es el aviso de umbral de la fase 4, dicho sin una sola palabra
     * técnica: en vez de «el delantero deja de caber 2 veces por fila»,
     * «si la pides un poquito más ancha, la tela sube X %».
     *
     * @param array<string, mixed> $elecciones
     * @return array<string, mixed>|null
     */
    public function avisoDeCorte(array $elecciones): ?array
    {
        $orden = array_keys($this->catalogo['corte']['opciones']);
        $actual = array_search($elecciones['corte'], $orden, true);

        if ($actual === false || $actual >= count($orden) - 1) {
            return null;
        }

        $siguiente = $orden[$actual + 1];

        try {
            $aqui  = $this->calcular($elecciones);
            $alla  = $this->calcular(array_merge($elecciones, ['corte' => $siguiente]));
        } catch (\Throwable) {
            return null;
        }

        $metrosAqui = array_sum($aqui['costeo']->metrosPorRol);
        $metrosAlla = array_sum($alla['costeo']->metrosPorRol);

        if ($metrosAqui <= 0) {
            return null;
        }

        $salto = ($metrosAlla / $metrosAqui) - 1;

        // Solo se avisa cuando el salto es grande de verdad. Un aumento
        // proporcional de tela no es noticia; un escalón sí.
        if ($salto < 0.18) {
            return null;
        }

        return [
            'siguiente'      => $this->catalogo['corte']['opciones'][$siguiente]['nombre'],
            'salto_pct'      => round($salto * 100, 1),
            'costo_aqui'     => round($aqui['costeo']->costoPromedioPonderado),
            'costo_alla'     => round($alla['costeo']->costoPromedioPonderado),
            'diferencia_lote' => round($alla['costeo']->inversionTotal - $aqui['costeo']->inversionTotal),
        ];
    }
}
