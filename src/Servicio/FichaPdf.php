<?php

declare(strict_types=1);

namespace Trazo\Servicio;

use Dompdf\Dompdf;
use Dompdf\Options;
use Trazo\Nucleo\Vista;

/**
 * Renderiza la ficha técnica a PDF.
 *
 * Dompdf no soporta flex ni grid, y para este documento eso no es una
 * limitación: una ficha técnica es tabular por naturaleza —medidas por
 * talla, insumos, curva— y las tablas son la maquetación correcta, no un
 * apaño para esquivar la herramienta.
 *
 * isRemoteEnabled queda en false a propósito: el documento no debe poder
 * traer nada de internet. Ni una fuente ni una imagen. Un PDF que
 * depende de un recurso remoto se rompe cuando el recurso se cae, y en
 * un taller sin buena conexión se rompe siempre.
 */
final class FichaPdf
{
    /**
     * @param array<string, mixed> $snapshot
     */
    public static function generar(array $snapshot, int $version, ?string $enlace = null): string
    {
        $html = Vista::renderParcial('ficha/documento', [
            'f'       => $snapshot,
            'version' => $version,
            'enlace'  => $enlace,
        ]);

        $opciones = new Options();
        $opciones->set('defaultFont', 'DejaVu Sans');   // trae tildes y ñ
        $opciones->set('isRemoteEnabled', false);       // nada de internet
        $opciones->set('isHtml5ParserEnabled', true);
        $opciones->set('chroot', TRAZO_RAIZ);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');        // el tamaño de Colombia
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** Nombre de archivo legible para el taller. */
    public static function nombreArchivo(array $snapshot, int $version): string
    {
        $base = $snapshot['referencia']['codigo'] ?? $snapshot['referencia']['nombre'];
        $base = preg_replace('/[^A-Za-z0-9\-_]+/', '-', (string) $base) ?? 'ficha';

        return trim($base, '-') . '-ficha-v' . $version . '.pdf';
    }
}
