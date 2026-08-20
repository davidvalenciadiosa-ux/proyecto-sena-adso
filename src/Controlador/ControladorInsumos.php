<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioInsumos;

/**
 * Insumos de la marca.
 *
 * Dos operaciones distintas:
 *
 *   PRECIO PROPIO   corregir el precio de un insumo del catálogo. Lo que
 *                   se deja vacío se sigue heredando.
 *   INSUMO PROPIO   crear uno que el catálogo compartido no tiene.
 *
 * La primera es la que se usa el 90 % de las veces, y por eso es la que
 * está a un clic desde la lista.
 */
final class ControladorInsumos
{
    public function __construct(
        private readonly RepositorioInsumos $insumos = new RepositorioInsumos(),
    ) {
    }

    public function lista(): void
    {
        $marcaId = Sesion::marcaId();

        Vista::render('insumos/lista', [
            'insumos'     => $this->insumos->todos($marcaId),
            'procedencia' => $this->insumos->resumenProcedencia($marcaId),
        ], 'Insumos y precios · TRAZO');
    }

    public function precio(): void
    {
        $marcaId  = Sesion::marcaId();
        $insumoId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $insumo   = $this->insumos->buscar($marcaId, $insumoId);

        if ($insumo === null) {
            http_response_code(404);
            Vista::render('error', [
                'codigo'  => 404,
                'mensaje' => 'Ese insumo no existe o no está disponible para tu marca.',
            ], 'No encontrado · TRAZO');

            return;
        }

        if (!Enrutador::esPost()) {
            Vista::render('insumos/precio', [
                'insumo' => $insumo,
            ], 'Precio de ' . $insumo->nombre() . ' · TRAZO');

            return;
        }

        Csrf::exigir();

        if (($_POST['accion'] ?? '') === 'heredar') {
            $this->insumos->borrarAjuste($marcaId, $insumoId);
            Sesion::mensaje('Este insumo vuelve a usar los valores del catálogo.');
            Enrutador::redirigir('insumos');
        }

        $precio = (string) ($_POST['precio'] ?? '');

        if ($precio !== '' && (float) $precio <= 0) {
            Sesion::mensaje('El precio tiene que ser mayor que cero.', 'error');
            Enrutador::redirigir('insumos/precio', ['id' => $insumoId]);
        }

        $this->insumos->guardarAjuste($marcaId, $insumoId, [
            'precio'           => $precio,
            'minimo_compra'    => (string) ($_POST['minimo_compra'] ?? ''),
            'costo_montaje'    => (string) ($_POST['costo_montaje'] ?? ''),
            'ancho_tela_cm'    => (string) ($_POST['ancho_tela_cm'] ?? ''),
            'gramaje_g_m2'     => (string) ($_POST['gramaje_g_m2'] ?? ''),
            'unidad_venta'     => (string) ($_POST['unidad_venta'] ?? ''),
            'proveedor_propio' => (string) ($_POST['proveedor_propio'] ?? ''),
            'notas'            => (string) ($_POST['notas'] ?? ''),
        ]);

        Sesion::mensaje('Precio actualizado. Tus costeos ya no usan el valor del catálogo para este insumo.');
        Enrutador::redirigir('insumos');
    }

    public function crear(): void
    {
        $marcaId = Sesion::marcaId();

        if (!Enrutador::esPost()) {
            Vista::render('insumos/crear', [
                'proveedores' => $this->insumos->proveedores(),
                'formulario'  => Sesion::tomarFormulario(),
            ], 'Nuevo insumo · TRAZO');

            return;
        }

        Csrf::exigir();

        $datos = [
            'proveedor_id'  => (int) ($_POST['proveedor_id'] ?? 0),
            'nombre'        => trim((string) ($_POST['nombre'] ?? '')),
            'categoria'     => (string) ($_POST['categoria'] ?? 'otro'),
            'tipo_cobro'    => (string) ($_POST['tipo_cobro'] ?? 'por_unidad'),
            'precio'        => (string) ($_POST['precio'] ?? '0'),
            'unidad_venta'  => (string) ($_POST['unidad_venta'] ?? 'unidad'),
            'minimo_compra' => (string) ($_POST['minimo_compra'] ?? ''),
            'costo_montaje' => (string) ($_POST['costo_montaje'] ?? ''),
            'ancho_tela_cm' => (string) ($_POST['ancho_tela_cm'] ?? ''),
            'tipo_ancho'    => (string) ($_POST['tipo_ancho'] ?? ''),
            'gramaje_g_m2'  => (string) ($_POST['gramaje_g_m2'] ?? ''),
            'composicion'   => (string) ($_POST['composicion'] ?? ''),
        ];

        $errores = $this->validarInsumo($datos);

        if ($errores !== []) {
            foreach ($errores as $error) {
                Sesion::mensaje($error, 'error');
            }

            Sesion::recordarFormulario($datos);
            Enrutador::redirigir('insumos/crear');
        }

        $this->insumos->crearPropio($marcaId, $datos);

        Sesion::mensaje('Insumo creado. Solo tu marca lo ve.');
        Enrutador::redirigir('insumos');
    }

    /**
     * Las mismas reglas que exige el motor de costos, aplicadas antes de
     * guardar. Si un insumo entra mal a la base de datos, el costeo falla
     * mucho después y en un sitio que no explica la causa.
     *
     * @param array<string, mixed> $datos
     * @return array<int, string>
     */
    private function validarInsumo(array $datos): array
    {
        $errores = [];

        if ($datos['nombre'] === '') {
            $errores[] = 'El insumo necesita un nombre.';
        }

        if ($datos['proveedor_id'] <= 0) {
            $errores[] = 'Elige un proveedor.';
        }

        if ((float) $datos['precio'] <= 0) {
            $errores[] = 'El precio tiene que ser mayor que cero.';
        }

        if ($datos['categoria'] === 'tela' && $datos['ancho_tela_cm'] === '') {
            $errores[] = 'Una tela necesita su ancho de rollo: sin él no se puede calcular el trazo.';
        }

        if ($datos['unidad_venta'] === 'kilo' && $datos['gramaje_g_m2'] === '') {
            $errores[] = 'Si se vende por kilo hace falta el gramaje para convertir metros en kilos.';
        }

        if ($datos['tipo_cobro'] === 'por_unidad_con_minimo' && $datos['minimo_compra'] === '') {
            $errores[] = 'Indica el mínimo de compra que exige el proveedor.';
        }

        if ($datos['tipo_cobro'] === 'montaje_mas_unidad' && $datos['costo_montaje'] === '') {
            $errores[] = 'Indica el costo del montaje.';
        }

        return $errores;
    }
}
