<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\BaseDatos;
use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioFichas;
use Trazo\Servicio\ContextoReferencia;
use Trazo\Servicio\FichaPdf;
use Trazo\Servicio\GeneradorFicha;

/**
 * Emisión de fichas técnicas y vista pública para el taller.
 */
final class ControladorFichas
{
    /** Máximo de cotizaciones por hora desde una misma IP. */
    private const LIMITE_COTIZACIONES_HORA = 5;

    public function __construct(
        private readonly RepositorioFichas $fichas = new RepositorioFichas(),
    ) {
    }

    // -----------------------------------------------------------------
    // Con sesión
    // -----------------------------------------------------------------

    /** Lista de versiones emitidas y cotizaciones recibidas. */
    public function lista(): void
    {
        $marcaId = Sesion::marcaId();
        $id      = (int) ($_GET['id'] ?? 0);

        $contexto = ContextoReferencia::cargar($marcaId, $id);

        if ($contexto === null) {
            $this->noEncontrada();

            return;
        }

        Vista::render('referencias/fichas', [
            'referencia'   => $contexto->referencia,
            'contexto'     => $contexto,
            'fichas'       => $this->fichas->deReferencia($marcaId, $id),
            'cotizaciones' => $this->fichas->cotizacionesDe($marcaId, $id),
            'urlBase'      => $this->urlBase(),
            'faltanTelas'  => $contexto->faltanTelas(),
        ], 'Ficha técnica · ' . $contexto->referencia['nombre'] . ' · TRAZO');
    }

    /** Emite una versión nueva. */
    public function emitir(): void
    {
        Csrf::exigir();

        $marcaId = Sesion::marcaId();
        $id      = (int) ($_POST['id'] ?? 0);

        $contexto = ContextoReferencia::cargar($marcaId, $id);

        if ($contexto === null) {
            $this->noEncontrada();

            return;
        }

        try {
            $marca = (string) BaseDatos::valor('SELECT nombre FROM marcas WHERE id = ?', [$marcaId]);
            $snapshot = GeneradorFicha::construir($contexto, $marca);
            $emitida  = $this->fichas->emitir($id, $snapshot);
        } catch (\Throwable $e) {
            Sesion::mensaje('No se pudo generar la ficha: ' . $e->getMessage(), 'error');
            Enrutador::redirigir('referencias/fichas', ['id' => $id]);
        }

        Sesion::mensaje('Ficha v' . $emitida['version'] . ' generada. Ya puedes compartir el enlace.');
        Enrutador::redirigir('referencias/fichas', ['id' => $id]);
    }

    public function revocar(): void
    {
        Csrf::exigir();

        $marcaId  = Sesion::marcaId();
        $fichaId  = (int) ($_POST['ficha_id'] ?? 0);
        $ficha    = $this->fichas->buscar($marcaId, $fichaId);

        if ($ficha === null) {
            $this->noEncontrada();

            return;
        }

        $this->fichas->revocar($marcaId, $fichaId);

        Sesion::mensaje('Enlace anulado. Quien lo tenga ya no puede abrirlo.');
        Enrutador::redirigir('referencias/fichas', ['id' => (int) $ficha['referencia_id']]);
    }

    // -----------------------------------------------------------------
    // Público · sin sesión
    // -----------------------------------------------------------------

    /**
     * Vista que abre el taller. No exige cuenta ni instalación.
     *
     * Todo lo que muestra sale del snapshot congelado, no de las tablas
     * vivas: si la marca cambia una medida después de compartir el
     * enlace, el taller sigue viendo exactamente lo que cotizó.
     */
    public function publica(): void
    {
        $token = (string) ($_GET['t'] ?? '');
        $ficha = $this->fichas->porToken($token);

        if ($ficha === null) {
            $this->enlaceInvalido();

            return;
        }

        // Sesión anónima: solo sirve para emitir el token del formulario.
        Sesion::iniciar();

        $enviado = null;

        if (($_SESSION['cotizado'][$ficha['id']] ?? false) === true) {
            $enviado = 'Ya la recibimos.';
        }

        $this->pintarPublica($ficha, $token, $enviado, null, []);
    }

    /** Recibe la cotización del taller. */
    public function cotizar(): void
    {
        $token = (string) ($_POST['t'] ?? '');
        $ficha = $this->fichas->porToken($token);

        if ($ficha === null) {
            $this->enlaceInvalido();

            return;
        }

        Sesion::iniciar();

        if (!Csrf::valido($_POST['_csrf'] ?? null)) {
            $this->pintarPublica(
                $ficha,
                $token,
                null,
                'La página estuvo abierta demasiado tiempo. Vuelve a enviarla.',
                $_POST
            );

            return;
        }

        // Trampa para robots: una persona no ve ese campo y no lo llena.
        // Se responde como si hubiera funcionado, para no darle pistas.
        if (trim((string) ($_POST['sitio'] ?? '')) !== '') {
            $this->pintarPublica($ficha, $token, 'Gracias.', null, []);

            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        if ($this->fichas->cotizacionesRecientesDe($ip) >= self::LIMITE_COTIZACIONES_HORA) {
            $this->pintarPublica(
                $ficha,
                $token,
                null,
                'Ya enviaste varias cotizaciones en la última hora. Intenta más tarde.',
                $_POST
            );

            return;
        }

        $nombre = trim((string) ($_POST['taller_nombre'] ?? ''));
        $costo  = (float) ($_POST['costo_confeccion_unitario'] ?? 0);

        if ($nombre === '' || $costo <= 0) {
            $this->pintarPublica(
                $ficha,
                $token,
                null,
                'Falta el nombre del taller o el costo por prenda.',
                $_POST
            );

            return;
        }

        $this->fichas->guardarCotizacion((int) $ficha['id'], [
            'taller_nombre'             => $nombre,
            'contacto'                  => $_POST['contacto'] ?? '',
            'costo_confeccion_unitario' => $costo,
            'dias_entrega'              => $_POST['dias_entrega'] ?? '',
            'observaciones'             => $_POST['observaciones'] ?? '',
        ], $ip);

        $_SESSION['cotizado'][$ficha['id']] = true;

        $this->pintarPublica(
            $ficha,
            $token,
            'La marca la verá en su panel. Si necesita algo más, te contacta.',
            null,
            []
        );
    }

    /**
     * PDF de la ficha.
     *
     * Accesible con el token, sin sesión: el taller tiene que poder
     * imprimirla. Y accesible con sesión desde el panel de la marca.
     */
    public function pdf(): void
    {
        $token = (string) ($_GET['t'] ?? '');

        if ($token !== '') {
            $ficha = $this->fichas->porToken($token);
        } else {
            $ficha = Sesion::hayUsuario()
                ? $this->fichas->buscar(Sesion::marcaId(), (int) ($_GET['id'] ?? 0))
                : null;
        }

        if ($ficha === null) {
            $this->enlaceInvalido();

            return;
        }

        $snapshot = BaseDatos::json($ficha['snapshot']);
        $enlace   = $this->urlBase() . '?r=ficha&t=' . $ficha['token_publico'];

        $pdf = FichaPdf::generar($snapshot, (int) $ficha['version'], $enlace);

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="'
            . FichaPdf::nombreArchivo($snapshot, (int) $ficha['version']) . '"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Robots-Tag: noindex');

        echo $pdf;
        exit;
    }

    // -----------------------------------------------------------------
    // Auxiliares
    // -----------------------------------------------------------------

    /**
     * @param array<string, mixed> $ficha
     * @param array<string, mixed> $previo
     */
    private function pintarPublica(
        array $ficha,
        string $token,
        ?string $enviado,
        ?string $error,
        array $previo,
    ): void {
        // La vista pública no pasa por la plantilla de la aplicación: es
        // un documento autónomo, sin barra de navegación ni hoja de
        // estilos aparte.
        header('X-Robots-Tag: noindex, nofollow');

        echo Vista::renderParcial('ficha/publica', [
            'f'       => BaseDatos::json($ficha['snapshot']),
            'ficha'   => $ficha,
            'token'   => $token,
            'enviado' => $enviado,
            'error'   => $error,
            'previo'  => $previo,
            'csrf'    => Csrf::token(),
        ]);
    }

    private function urlBase(): string
    {
        $config = BaseDatos::config();

        return rtrim((string) ($config['app']['url_base'] ?? ''), '/') . '/';
    }

    private function noEncontrada(): void
    {
        http_response_code(404);
        Vista::render('error', [
            'codigo'  => 404,
            'mensaje' => 'Esa referencia no existe o no es de tu marca.',
        ], 'No encontrada · TRAZO');
    }

    /**
     * Un enlace inválido, revocado o inventado responde exactamente igual.
     * Distinguirlos le diría a quien prueba tokens al azar cuándo acertó
     * la forma correcta.
     */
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
            . '<p>Puede que la marca haya publicado una versión nueva de la ficha. '
            . 'Pídele el enlace actualizado.</p></body></html>';
        exit;
    }
}
