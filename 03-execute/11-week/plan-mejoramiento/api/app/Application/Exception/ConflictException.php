<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * The operation clashes with the current state: duplicate name or document, no available units,
 * line already returned, retiring equipment that has open loans, teacher with overdue items.
 * Infrastructure maps it to 409 (CA-02.2, CA-03.5, CA-05.1, CA-06.3, CA-06.5, CA-07.2).
 */
final class ConflictException extends ApplicationException
{
}
