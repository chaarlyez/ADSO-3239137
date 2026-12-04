<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\DomainException;

/**
 * Catalog aggregate (architecture §4). It holds `totalUnits` and `availableUnits` and is the only
 * one that decrements or returns units. Invariant: 0 ≤ available ≤ total (RN-1), the same one that
 * the database `CHECK` repeats (Art. VI). Deletion is logical (`deletedAt`): an inactive item
 * leaves the catalog but survives in past loans (ADR-003, RN-5).
 *
 * The atomic decrement against concurrency (RNF-2) is resolved by the repository with a conditional
 * UPDATE; `dispatchOne()` is the equivalent domain guard for tests without a database.
 */
final class Equipment
{
    private string $name;

    public function __construct(
        private ?int $id,
        string $name,
        private Reference $reference,
        private int $categoryId,
        private int $totalUnits,
        private int $availableUnits,
        private ?string $photoKey = null,
        private ?\DateTimeImmutable $deletedAt = null,
    ) {
        $name = trim($name);
        if ($name === '') {
            throw new DomainException('El nombre del equipo es obligatorio.');
        }
        if ($totalUnits < 1) {
            throw new DomainException('El total de unidades debe ser al menos 1.');
        }
        if ($availableUnits < 0 || $availableUnits > $totalUnits) {
            throw new DomainException('Las unidades disponibles deben estar entre 0 y el total.');
        }
        if ($photoKey === '') {
            throw new DomainException('La clave de la foto no puede ser una cadena vacía.');
        }

        $this->name = $name;
    }

    /** Registration of a new equipment item: available units start equal to the total (CA-03.1). */
    public static function create(
        string $name,
        Reference $reference,
        int $categoryId,
        int $totalUnits,
        ?string $photoKey = null,
    ): self {
        return new self(null, $name, $reference, $categoryId, $totalUnits, $totalUnits, $photoKey);
    }

    /** Decrements a unit on lending; with no available units it throws (CA-06.3). */
    public function dispatchOne(): void
    {
        if ($this->availableUnits <= 0) {
            throw new DomainException('No hay unidades disponibles de este equipo.');
        }
        $this->availableUnits--;
    }

    /** Returns a unit; it never exceeds the total (CA-07.3, RN-1). */
    public function returnOne(): void
    {
        if ($this->availableUnits >= $this->totalUnits) {
            throw new DomainException('Las unidades disponibles no pueden superar el total.');
        }
        $this->availableUnits++;
    }

    /**
     * Changes the total and adjusts the available count by the same difference; it never leaves the
     * available count negative (CA-03.3).
     */
    public function changeTotal(int $newTotal): void
    {
        if ($newTotal < 1) {
            throw new DomainException('El total de unidades debe ser al menos 1.');
        }
        $newAvailable = $this->availableUnits + ($newTotal - $this->totalUnits);
        if ($newAvailable < 0) {
            throw new DomainException('El nuevo total dejaría unidades disponibles negativas.');
        }
        $this->totalUnits = $newTotal;
        $this->availableUnits = $newAvailable;
    }

    /** Logical deletion: marks inactive while keeping the equipment (ADR-003, RN-5). */
    public function softDelete(\DateTimeImmutable $at): void
    {
        $this->deletedAt = $at;
    }

    public function isActive(): bool
    {
        return $this->deletedAt === null;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function reference(): Reference
    {
        return $this->reference;
    }

    public function categoryId(): int
    {
        return $this->categoryId;
    }

    public function totalUnits(): int
    {
        return $this->totalUnits;
    }

    public function availableUnits(): int
    {
        return $this->availableUnits;
    }

    public function photoKey(): ?string
    {
        return $this->photoKey;
    }

    public function deletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }
}
