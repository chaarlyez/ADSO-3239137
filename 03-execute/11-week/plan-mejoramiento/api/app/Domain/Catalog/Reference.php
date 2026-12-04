<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\DomainException;

/**
 * The reference of an equipment item (CA-03.2): 3 to 40 characters from the set `[A-Z0-9-]`, stored
 * in uppercase and trimmed. Immutable value object: if it can be built, it is valid. Uniqueness
 * among active equipment is enforced by the database (partial index, data-model §9), not by this
 * object.
 */
final readonly class Reference
{
    private const MIN = 3;
    private const MAX = 40;
    private const PATTERN = '/^[A-Z0-9-]+$/';

    private function __construct(public string $value)
    {
    }

    /** Normalizes (trims and uppercases) and validates; throws if it does not comply. */
    public static function fromInput(string $raw): self
    {
        $normalized = strtoupper(trim($raw));
        $length = strlen($normalized);

        if ($length < self::MIN || $length > self::MAX) {
            throw new DomainException('La referencia debe tener entre 3 y 40 caracteres.');
        }

        if (preg_match(self::PATTERN, $normalized) !== 1) {
            throw new DomainException('La referencia solo admite letras, dígitos y guion.');
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
