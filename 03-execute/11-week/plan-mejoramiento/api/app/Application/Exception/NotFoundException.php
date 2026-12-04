<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * The requested resource does not exist or fell out of scope (retired equipment, nonexistent
 * line…). Infrastructure maps it to 404 (CA-04.3, CA-07.1).
 */
final class NotFoundException extends ApplicationException
{
}
