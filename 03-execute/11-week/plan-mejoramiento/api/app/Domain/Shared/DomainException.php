<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Violation of a domain invariant (constitution, Art. I: plain PHP, no Illuminate).
 *
 * The message is user-facing text and is therefore written in Spanish (Art. XI). The infrastructure
 * layer maps this exception to the single error body (RNF-4); the domain knows nothing about HTTP
 * status codes.
 */
final class DomainException extends \DomainException
{
}
