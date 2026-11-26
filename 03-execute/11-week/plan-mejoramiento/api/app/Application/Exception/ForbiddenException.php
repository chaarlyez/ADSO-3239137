<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * El usuario está autenticado pero su rol no alcanza para la operación. Infraestructura la traduce
 * a 403 (CA-01.3).
 */
final class ForbiddenException extends ApplicationException
{
}
