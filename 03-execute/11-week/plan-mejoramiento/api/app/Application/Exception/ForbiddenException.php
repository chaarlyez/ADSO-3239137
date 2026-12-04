<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * The user is authenticated but their role is not enough for the operation. Infrastructure maps it
 * to 403 (CA-01.3).
 */
final class ForbiddenException extends ApplicationException
{
}
