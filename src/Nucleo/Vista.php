<?php

declare(strict_types=1);

namespace Trazo\Nucleo;

use RuntimeException;

/**
 * Renderizado de vistas.
 *
 * Sin motor de plantillas: PHP ya es uno. Lo importante es que TODA
 * salida pase por escapar(), porque cualquier texto que escriba el
 * usuario —el nombre de una referencia, una nota de proceso— acaba en
 * el HTML y sería una vía de XSS.
 */
final class Vista
{
    private function __construct()
    {
    }

    /**
     * Renderiza una vista dentro de la plantilla general.
     *
     * @param array<string, mixed> $datos
     */
    public static function render(string $vista, array $datos = [], string $titulo = 'TRAZO'): void
    {
        $contenido = self::renderParcial($vista, $datos);

        $rutaPlantilla = TRAZO_RAIZ . '/vistas/plantilla.php';

        if (!is_file($rutaPlantilla)) {
            throw new RuntimeException('Falta vistas/plantilla.php');
        }

        $mensajes = Sesion::tomarMensajes();

        require $rutaPlantilla;
    }

    /**
     * Renderiza una vista suelta y devuelve su HTML.
     *
     * @param array<string, mixed> $datos
     */
    public static function renderParcial(string $vista, array $datos = []): string
    {
        $ruta = TRAZO_RAIZ . '/vistas/' . str_replace('..', '', $vista) . '.php';

        if (!is_file($ruta)) {
            throw new RuntimeException("No existe la vista «{$vista}».");
        }

        extract($datos, EXTR_SKIP);

        ob_start();
        require $ruta;

        return (string) ob_get_clean();
    }

    /** Escapa texto para insertarlo en HTML. */
    public static function escapar(mixed $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Construye una URL interna.
     *
     * Se usa el parámetro ?r= en vez de rutas bonitas a propósito: así el
     * proyecto funciona en cualquier XAMPP recién instalado, sin depender
     * de que mod_rewrite esté activo. Una dependencia menos que explicar
     * al momento de sustentarlo.
     *
     * @param array<string, string|int> $parametros
     */
    public static function url(string $ruta = '', array $parametros = []): string
    {
        $base = 'index.php';

        if ($ruta !== '') {
            $parametros = ['r' => $ruta] + $parametros;
        }

        return $parametros === [] ? $base : $base . '?' . http_build_query($parametros);
    }

    /** Formatea un valor en pesos colombianos. */
    public static function pesos(float $valor, int $decimales = 0): string
    {
        return '$' . number_format($valor, $decimales, ',', '.');
    }

    /** Formatea un número con coma decimal. */
    public static function numero(float $valor, int $decimales = 2): string
    {
        return number_format($valor, $decimales, ',', '.');
    }
}
