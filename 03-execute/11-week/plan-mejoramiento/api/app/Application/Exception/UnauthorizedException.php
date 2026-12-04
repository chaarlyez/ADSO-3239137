<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * Invalid credentials or a missing/expired token. The message does **not** reveal whether the
 * username or the password failed (CA-01.2). Infrastructure maps it to 401 (CA-01.1, CA-01.3).
 */
final class UnauthorizedException extends ApplicationException
{
}
