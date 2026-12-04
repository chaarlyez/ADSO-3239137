<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * The request is well-formed but breaks an input business rule: requesting the `admin` role through
 * the API, repeating equipment in a loan, exceeding the cap of 2 unreturned items, an inverted date
 * range. Infrastructure maps it to 422 (CA-02.3, CA-06.2, CA-06.4, CA-10.2).
 */
final class ValidationException extends ApplicationException
{
}
