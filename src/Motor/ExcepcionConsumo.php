<?php

declare(strict_types=1);

namespace Trazo\Motor;

use RuntimeException;

/**
 * Error del motor de consumo.
 *
 * Se usa para condiciones que el usuario puede corregir (una pieza que
 * no cabe en el ancho de tela elegido, una medida que falta), no para
 * fallos de programación. La interfaz las muestra tal cual.
 */
class ExcepcionConsumo extends RuntimeException
{
}
