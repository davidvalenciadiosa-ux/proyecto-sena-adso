<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioTalleres;

/**
 * La agenda de talleres de la marca.
 *
 * ---------------------------------------------------------------------
 * NO ES UN DIRECTORIO, ES UNA AGENDA
 * ---------------------------------------------------------------------
 * Aquí no se descubren talleres nuevos ni se comparan ofertas: eso sería
 * un marketplace, y está fuera de alcance. Esto es la libreta de a quién
 * le manda a hacer sus prendas esta marca, para que una producción pueda
 * apuntar a un taller de verdad en vez de a un nombre escrito a mano.
 *
 * Es la mitad que faltaba de D-10. Hasta ahora `producciones.taller_id`
 * quedaba siempre en NULL porque no había forma de crear un taller, así
 * que el nombre viajaba como texto libre — y por eso la pantalla de
 * dispersión no podía enlazar a nada.
 *
 * Los talleres semilla se ven pero no se editan: los comparte todo el
 * mundo, así que cambiarlos le cambiaría la agenda a las demás marcas.
 */
final class ControladorTalleres
{
    public function __construct(
        private readonly RepositorioTalleres $talleres = new RepositorioTalleres(),
    ) {
    }

    public function lista(): void
    {
        Vista::render('talleres/lista', [
            'talleres' => $this->talleres->todos(Sesion::marcaId()),
        ], 'Talleres · MOLDE');
    }

    /** Formulario de alta o de edición, según venga `id`. */
    public function editar(): void
    {
        $marcaId = Sesion::marcaId();
        $id      = (int) ($_GET['id'] ?? 0);
        $taller  = null;

        if ($id > 0) {
            $taller = $this->talleres->buscar($marcaId, $id);

            if ($taller === null) {
                $this->noExiste();

                return;
            }

            if (!$taller['propio']) {
                Sesion::mensaje(
                    'Los talleres del catálogo compartido no se editan: los ven todas las marcas.',
                    'error'
                );
                Enrutador::redirigir('talleres');
            }
        }

        Vista::render('talleres/editar', [
            'taller' => $taller,
        ], ($taller === null ? 'Nuevo taller' : $taller['nombre']) . ' · MOLDE');
    }

    public function guardar(): void
    {
        Csrf::exigir();

        $marcaId = Sesion::marcaId();
        $id      = (int) ($_POST['id'] ?? 0);

        $datos = [
            'nombre'   => trim((string) ($_POST['nombre'] ?? '')),
            'ciudad'   => trim((string) ($_POST['ciudad'] ?? '')),
            'contacto' => trim((string) ($_POST['contacto'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
        ];

        if ($datos['nombre'] === '') {
            Sesion::mensaje('El taller necesita un nombre.', 'error');
            Enrutador::redirigir('talleres/editar', $id > 0 ? ['id' => $id] : []);
        }

        if ($id > 0) {
            $taller = $this->talleres->buscar($marcaId, $id);

            if ($taller === null || !$taller['propio']) {
                $this->noExiste();

                return;
            }

            $this->talleres->actualizar($marcaId, $id, $datos);
            Sesion::mensaje('Taller actualizado.');
        } else {
            $this->talleres->crear($marcaId, $datos);
            Sesion::mensaje('Taller agregado a tu agenda.');
        }

        Enrutador::redirigir('talleres');
    }

    public function eliminar(): void
    {
        Csrf::exigir();

        $marcaId = Sesion::marcaId();
        $id      = (int) ($_POST['id'] ?? 0);
        $taller  = $this->talleres->buscar($marcaId, $id);

        if ($taller === null || !$taller['propio']) {
            $this->noExiste();

            return;
        }

        // Un taller con producciones no se borra: la pantalla de
        // dispersión tiene que poder decir dónde se hizo cada una.
        if (!$this->talleres->eliminar($marcaId, $id)) {
            Sesion::mensaje(
                'No se puede borrar «' . $taller['nombre'] . '»: tiene producciones registradas. '
                . 'Si lo borráramos, tu histórico dejaría de decir dónde se hizo cada una.',
                'error'
            );
            Enrutador::redirigir('talleres');
        }

        Sesion::mensaje('Taller eliminado.');
        Enrutador::redirigir('talleres');
    }

    private function noExiste(): void
    {
        http_response_code(404);
        Vista::render('error', [
            'codigo'  => 404,
            'mensaje' => 'Ese taller no existe o no es de tu marca.',
        ], 'No encontrado · MOLDE');
    }
}
