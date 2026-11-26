<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * El recurso pedido no existe o quedó fuera de alcance (equipo dado de baja, línea inexistente…).
 * Infraestructura la traduce a 404 (CA-04.3, CA-07.1).
 */
final class NotFoundException extends ApplicationException
{
}
