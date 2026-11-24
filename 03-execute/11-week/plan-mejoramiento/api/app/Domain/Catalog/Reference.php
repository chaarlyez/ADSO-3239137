<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\DomainException;

/**
 * La referencia de un equipo (CA-03.2): de 3 a 40 caracteres del conjunto `[A-Z0-9-]`, guardada
 * en mayúsculas y recortada. Objeto de valor inmutable: si se construye, es válida. La unicidad
 * entre equipos activos la impone la base (índice parcial, data-model §9), no este objeto.
 */
final readonly class Reference
{
    private const MIN = 3;
    private const MAX = 40;
    private const PATTERN = '/^[A-Z0-9-]+$/';

    private function __construct(public string $value)
    {
    }

    /** Normaliza (recorta y pasa a mayúsculas) y valida; lanza si no cumple. */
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
