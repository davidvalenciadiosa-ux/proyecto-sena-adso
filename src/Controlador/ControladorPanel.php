<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioInsumos;
use Trazo\Repositorio\RepositorioProducciones;
use Trazo\Repositorio\RepositorioReferencias;
use Trazo\Repositorio\RepositorioTalleres;

/**
 * El tablero de la marca.
 *
 * ---------------------------------------------------------------------
 * NO ES UNA PARED DE INDICADORES
 * ---------------------------------------------------------------------
 * Hasta ahora, entrar con sesión llevaba a la lista de referencias: una
 * lista no es un punto de entrada, es un archivador. Un tablero tiene que
 * responder «¿qué tengo que hacer hoy?» y no «¿cuántas cosas tengo?».
 *
 * Por eso lo primero que aparece es lo único que caduca: las producciones
 * cuya fecha pactada ya pasó y siguen sin cerrar. Cada una de esas es un
 * dato de consumo real que todavía no entró, y sin ese dato la
 * calibración —lo único que este sistema tiene y el mercado no— no
 * existe.
 *
 * Todos los datos salen de consultas que ya existían. No hay ninguna
 * pantalla que exista solo para tener números.
 */
final class ControladorPanel
{
    public function __construct(
        private readonly RepositorioProducciones $producciones = new RepositorioProducciones(),
        private readonly RepositorioReferencias $referencias = new RepositorioReferencias(),
        private readonly RepositorioInsumos $insumos = new RepositorioInsumos(),
        private readonly RepositorioTalleres $talleres = new RepositorioTalleres(),
    ) {
    }

    public function tablero(): void
    {
        $marcaId = Sesion::marcaId();

        $referencias  = $this->referencias->listar($marcaId);
        $producciones = $this->producciones->listar($marcaId);

        $abiertas = array_values(array_filter(
            $producciones,
            static fn (array $p): bool => $p['estado'] === 'abierta'
        ));

        $cerradas = array_values(array_filter(
            $producciones,
            static fn (array $p): bool => $p['estado'] === 'entregada'
        ));

        Vista::render('panel/tablero', [
            'vencidas'     => $this->producciones->vencidas($marcaId),
            'abiertas'     => $abiertas,
            'cerradas'     => count($cerradas),
            'referencias'  => $referencias,
            'talleres'     => $this->talleres->todos($marcaId),
            'procedencia'  => $this->insumos->resumenProcedencia($marcaId),
            'nombre'       => Sesion::nombre(),
        ], 'Tu marca · MOLDE');
    }
}
