<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * Credenciales inválidas o token ausente/vencido. El mensaje **no** revela si falló el usuario o la
 * clave (CA-01.2). Infraestructura la traduce a 401 (CA-01.1, CA-01.3).
 */
final class UnauthorizedException extends ApplicationException
{
}
