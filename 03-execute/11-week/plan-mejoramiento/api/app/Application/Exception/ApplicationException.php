<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * Root of **use-case** failures (architecture §6). Unlike
 * {@see \App\Domain\Shared\DomainException} (a broken domain invariant), these flag
 * coordination situations: not found, conflict, unauthenticated, forbidden, invalid.
 *
 * The application knows nothing about HTTP status codes (Art. XI): the infrastructure layer is the
 * one that maps **each subclass** to the status of the single error body (RNF-4). The message is
 * user-facing text and is written in Spanish (Art. VI, RN-6).
 */
abstract class ApplicationException extends \RuntimeException
{
}
