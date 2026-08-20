<?php

declare(strict_types=1);

namespace Trazo\Motor;

use RuntimeException;

/**
 * Error del motor de costos.
 *
 * Igual que ExcepcionConsumo, se reserva para condiciones que el usuario
 * puede corregir: un insumo sin precio, un margen imposible, una tela
 * vendida por kilo sin gramaje declarado.
 */
class ExcepcionCosto extends RuntimeException
{
}
