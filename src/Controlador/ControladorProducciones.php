<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioProducciones;
use Trazo\Repositorio\RepositorioTalleres;
use Trazo\Servicio\ContextoReferencia;
use Trazo\Servicio\ServicioCalibracion;

/**
 * Producciones y registro del consumo real.
 *
 * ---------------------------------------------------------------------
 * LA PANTALLA DE CIERRE ES LA MÁS IMPORTANTE DEL SISTEMA
 * ---------------------------------------------------------------------
 * Si registrar el consumo real toma más de diez segundos, no se
 * registra. Y sin ese dato la calibración no existe y TRAZO es una
 * calculadora más.
 *
 * De ahí las decisiones del formulario de cierre:
 *
 *   - UN campo obligatorio por tela. Metros gastados. Nada más.
 *   - Viene PRECARGADO con el estimado, para que corregir sea cambiar
 *     dos dígitos y no digitar desde cero.
 *   - Unidades conformes, defectos, fecha y notas son opcionales y van
 *     plegados. Existen para quien quiera, no estorban a quien no.
 *   - Se abre por un enlace propio, sin pasar por el panel: la fecha
 *     pactada ya está en el sistema, así que ese día se manda el enlace
 *     y ya está.
 */
final class ControladorProducciones
{
    public function __construct(
        private readonly RepositorioProducciones $producciones = new RepositorioProducciones(),
        private readonly ServicioCalibracion $calibracion = new ServicioCalibracion(),
        private readonly RepositorioTalleres $talleres = new RepositorioTalleres(),
    ) {
    }

    // -----------------------------------------------------------------
    // Panel de la marca
    // -----------------------------------------------------------------

    public function lista(): void
    {
        $marcaId = Sesion::marcaId();
        $refId   = isset($_GET['id']) ? (int) $_GET['id'] : null;

        $contexto = $refId !== null ? ContextoReferencia::cargar($marcaId, $refId) : null;

        if ($refId !== null && $contexto === null) {
            $this->noEncontrada();

            return;
        }

        Vista::render('producciones/lista', [
            'referencia'   => $contexto?->referencia,
            'contexto'     => $contexto,
            'producciones' => $this->producciones->listar($marcaId, $refId),
            'talleres'     => $this->talleres->paraElegir($marcaId),
            'vencidas'     => $this->producciones->vencidas($marcaId),
            'urlBase'      => $this->urlBase(),
            'faltanTelas'  => $contexto?->faltanTelas() ?? false,
        ], 'Producciones · TRAZO');
    }

    /** Abre una producción congelando el estimado sin calibrar. */
    public function abrir(): void
    {
        Csrf::exigir();

        $marcaId  = Sesion::marcaId();
        $refId    = (int) ($_POST['id'] ?? 0);
        $contexto = ContextoReferencia::cargar($marcaId, $refId);

        if ($contexto === null) {
            $this->noEncontrada();

            return;
        }

        if ($contexto->curvaVacia) {
            Sesion::mensaje('Define primero la curva de tallas: sin lote no hay producción.', 'error');
            Enrutador::redirigir('referencias/editar', ['id' => $refId]);
        }

        // El taller sale de la agenda si se eligio uno. Si no, se acepta
        // un nombre escrito a mano: obligar a dar de alta un taller antes
        // de abrir una produccion seria poner un tramite delante del dato
        // que sostiene el sistema. Con id, la pantalla de dispersion puede
        // enlazar; sin id, al menos se sabe el nombre.
        $taller = $this->resolverTaller($marcaId);

        try {
            $abierta = $this->producciones->abrir(
                $marcaId,
                $contexto,
                (string) ($_POST['fecha_pactada'] ?? ''),
                $taller['nombre'],
                $taller['id'],
            );
        } catch (\Throwable $e) {
            Sesion::mensaje('No se pudo abrir la producción: ' . $e->getMessage(), 'error');
            Enrutador::redirigir('referencias/producciones', ['id' => $refId]);
        }

        Sesion::mensaje('Producción abierta. Guarda el enlace de cierre: el día pactado solo tendrás que escribir un número.');
        Enrutador::redirigir('referencias/producciones', ['id' => $refId]);
    }

    public function cancelar(): void
    {
        Csrf::exigir();

        $id  = (int) ($_POST['id'] ?? 0);
        $ref = (int) ($_POST['referencia_id'] ?? 0);

        $this->producciones->cancelar(Sesion::marcaId(), $id);

        Sesion::mensaje('Producción cancelada.');
        Enrutador::redirigir('referencias/producciones', ['id' => $ref]);
    }

    // -----------------------------------------------------------------
    // Cierre · el momento que decide si el proyecto vale
    // -----------------------------------------------------------------

    /**
     * Formulario de cierre. Se llega por token (sin sesión) o desde el
     * panel. Un número por tela y listo.
     */
    public function cierre(): void
    {
        [$produccion, $porToken] = $this->localizar();

        if ($produccion === null) {
            $this->enlaceInvalido();

            return;
        }

        $this->pintarCierre($produccion, $porToken, null, []);
    }

    /** Recibe el número. Es la escritura más importante del sistema. */
    public function registrar(): void
    {
        [$produccion, $porToken] = $this->localizar();

        if ($produccion === null) {
            $this->enlaceInvalido();

            return;
        }

        Sesion::iniciar();

        if (!Csrf::valido($_POST['_csrf'] ?? null)) {
            $this->pintarCierre($produccion, $porToken,
                'La página estuvo abierta demasiado tiempo. Vuelve a enviarla.', $_POST);

            return;
        }

        $consumos = $this->producciones->consumos((int) $produccion['id']);
        $metros   = [];
        $errores  = [];

        foreach ($consumos as $consumo) {
            $rol   = (string) $consumo['rol'];
            $valor = (float) ($_POST['metros'][$rol] ?? 0);

            if ($valor <= 0) {
                $errores[] = 'Falta los metros de la tela «' . $rol . '».';
                continue;
            }

            // Una muestra imposible se RECHAZA, no se recorta en silencio:
            // recortarla metería un dato falso en el promedio y lo daría
            // por bueno. Casi siempre es un cero de más al digitar.
            $problema = $this->calibracion->revisar((float) $consumo['consumo_estimado_base_m'], $valor);

            if ($problema !== null) {
                $errores[] = $problema;
                continue;
            }

            $metros[$rol] = $valor;
        }

        if ($errores !== []) {
            $this->pintarCierre($produccion, $porToken, implode(' ', $errores), $_POST);

            return;
        }

        $this->producciones->registrarConsumo((int) $produccion['id'], $metros, [
            'unidades_conformes' => $_POST['unidades_conformes'] ?? '',
            'unidades_defecto'   => $_POST['unidades_defecto'] ?? '',
            'fecha_entregada'    => $_POST['fecha_entregada'] ?? '',
            'notas'              => $_POST['notas'] ?? '',
        ]);

        // Y aquí es donde el sistema aprende.
        $this->calibracion->recalcularProduccion((int) $produccion['id']);

        if ($porToken) {
            $this->pintarCierre(
                $this->producciones->porToken((string) $_POST['t']),
                true,
                null,
                [],
                true
            );

            return;
        }

        Sesion::mensaje('Consumo registrado. Las próximas estimaciones de esta prenda ya lo tienen en cuenta.');
        Enrutador::redirigir('referencias/producciones', ['id' => (int) $produccion['referencia_id']]);
    }

    // -----------------------------------------------------------------
    // Histórico de calibración
    // -----------------------------------------------------------------

    /**
     * Qué ha aprendido el sistema sobre una prenda, y de dónde.
     *
     * Muestra cada observación con la producción de la que salió. Cuando
     * las muestras están dispersas, enlaza directamente a las dos que
     * marcan los extremos: una dispersión grande casi nunca significa que
     * se midió mal, significa que las producciones no son comparables. Un
     * promedio así no se ajusta, se investiga.
     */
    public function calibracion(): void
    {
        $marcaId  = Sesion::marcaId();
        $refId    = (int) ($_GET['id'] ?? 0);
        $contexto = ContextoReferencia::cargar($marcaId, $refId);

        if ($contexto === null) {
            $this->noEncontrada();

            return;
        }

        $tipoId = (int) $contexto->referencia['tipo_prenda_id'];
        $telas  = [];

        foreach ($contexto->rolesConInsumo() as $rol => $insumoId) {
            $telas[$rol] = [
                'nombre'        => $contexto->nombreTela($rol),
                'insumo_id'     => $insumoId,
                'resumen'       => $this->calibracion->resumen($tipoId, $insumoId),
                'observaciones' => $this->calibracion->observaciones($tipoId, $insumoId, $marcaId),
            ];
        }

        Vista::render('producciones/calibracion', [
            'referencia' => $contexto->referencia,
            'contexto'   => $contexto,
            'telas'      => $telas,
        ], 'Qué ha aprendido · ' . $contexto->referencia['nombre'] . ' · TRAZO');
    }

    /** Excluye o vuelve a incluir una observación del promedio. */
    public function excluir(): void
    {
        Csrf::exigir();

        $marcaId  = Sesion::marcaId();
        $consumoId = (int) ($_POST['consumo_id'] ?? 0);
        $refId     = (int) ($_POST['referencia_id'] ?? 0);
        $excluir   = ($_POST['accion'] ?? '') === 'excluir';

        // Se comprueba que la observación sea de esta marca antes de tocarla.
        $duena = \Trazo\Nucleo\BaseDatos::valor(
            'SELECT r.marca_id
               FROM produccion_consumos pc
               JOIN producciones p ON p.id = pc.produccion_id
               JOIN referencias  r ON r.id = p.referencia_id
              WHERE pc.id = ?',
            [$consumoId]
        );

        if ((int) $duena !== $marcaId) {
            $this->noEncontrada();

            return;
        }

        $this->calibracion->excluir(
            $consumoId,
            $excluir,
            $excluir ? trim((string) ($_POST['motivo'] ?? 'Excluida por el usuario')) : null
        );

        Sesion::mensaje($excluir
            ? 'Muestra excluida del promedio. Sigue en el histórico con su motivo.'
            : 'Muestra vuelta a incluir. El factor se recalculó.');

        Enrutador::redirigir('referencias/calibracion', ['id' => $refId]);
    }

    // -----------------------------------------------------------------
    // Auxiliares
    // -----------------------------------------------------------------

    /**
     * Localiza la producción por token (sin sesión) o por id (con sesión).
     *
     * @return array{0: array<string, mixed>|null, 1: bool}
     */
    private function localizar(): array
    {
        $token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');

        if ($token !== '') {
            return [$this->producciones->porToken($token), true];
        }

        if (!Sesion::hayUsuario()) {
            return [null, false];
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

        return [$this->producciones->buscar(Sesion::marcaId(), $id), false];
    }

    /** @param array<string, mixed> $produccion */
    private function pintarCierre(
        ?array $produccion,
        bool $porToken,
        ?string $error,
        array $previo,
        bool $listo = false,
    ): void {
        if ($produccion === null) {
            $this->enlaceInvalido();

            return;
        }

        $datos = [
            'produccion' => $produccion,
            'consumos'   => $this->producciones->consumos((int) $produccion['id']),
            'porToken'   => $porToken,
            'error'      => $error,
            'previo'     => $previo,
            'listo'      => $listo,
            'csrf'       => Csrf::token(),
            'atraso'     => RepositorioProducciones::diasDeAtraso(
                $produccion['fecha_pactada'],
                $produccion['fecha_entregada']
            ),
        ];

        if ($porToken) {
            // Documento autónomo, igual que la ficha del taller: quien
            // abre este enlace puede no tener sesión ni ganas de tenerla.
            header('X-Robots-Tag: noindex, nofollow');
            echo Vista::renderParcial('producciones/cierre_publico', $datos);

            return;
        }

        Vista::render('producciones/cierre', $datos, 'Cerrar producción · TRAZO');
    }

    private function urlBase(): string
    {
        $config = \Trazo\Nucleo\BaseDatos::config();

        return rtrim((string) ($config['app']['url_base'] ?? ''), '/') . '/';
    }

    private function noEncontrada(): void
    {
        http_response_code(404);
        Vista::render('error', [
            'codigo'  => 404,
            'mensaje' => 'Eso no existe o no es de tu marca.',
        ], 'No encontrada · TRAZO');
    }

    private function enlaceInvalido(): void
    {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Enlace no disponible</title>'
            . '<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;padding:3rem 1.5rem;'
            . 'max-width:30rem;color:#1a1a1a}h1{font-size:1.25rem}</style></head><body>'
            . '<h1>Este enlace ya no está disponible</h1>'
            . '<p>Puede que la producción ya se haya cerrado. Pide el enlace actualizado.</p>'
            . '</body></html>';
        exit;
    }
    /**
     * Devuelve el taller elegido: id y nombre.
     *
     * Prioriza el desplegable de la agenda. Si la persona escribió un
     * nombre a mano, se guarda solo el nombre y `taller_id` queda NULL —
     * que es el caso que D-10 quiere que sea la excepción y no la regla.
     *
     * No se obliga a dar de alta un taller antes de abrir una producción:
     * eso sería poner un trámite delante del dato que sostiene el sistema.
     *
     * @return array{id: ?int, nombre: ?string}
     */
    private function resolverTaller(int $marcaId): array
    {
        $id = (int) ($_POST['taller_id'] ?? 0);

        if ($id > 0) {
            $taller = $this->talleres->buscar($marcaId, $id);

            if ($taller !== null) {
                return ['id' => $id, 'nombre' => $taller['nombre']];
            }
        }

        $nombre = trim((string) ($_POST['taller_nombre'] ?? ''));

        return ['id' => null, 'nombre' => $nombre !== '' ? $nombre : null];
    }
}
