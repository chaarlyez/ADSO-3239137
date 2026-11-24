<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\DomainException;

/**
 * Agregado de catálogo (architecture §4). Guarda `totalUnits` y `availableUnits` y es el único
 * que descuenta o devuelve unidades. Invariante: 0 ≤ disponibles ≤ total (RN-1), la misma que el
 * `CHECK` de la base repite (Art. VI). La baja es lógica (`deletedAt`): un equipo inactivo deja el
 * catálogo pero sobrevive en los préstamos pasados (ADR-003, RN-5).
 *
 * El descuento atómico frente a la concurrencia (RNF-2) lo resuelve el repositorio con un UPDATE
 * condicional; `dispatchOne()` es la guarda de dominio equivalente para las pruebas sin base.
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

    /** Alta de un equipo nuevo: las unidades disponibles arrancan iguales al total (CA-03.1). */
    public static function create(
        string $name,
        Reference $reference,
        int $categoryId,
        int $totalUnits,
        ?string $photoKey = null,
    ): self {
        return new self(null, $name, $reference, $categoryId, $totalUnits, $totalUnits, $photoKey);
    }

    /** Descuenta una unidad al prestar; sin unidades disponibles lanza (CA-06.3). */
    public function dispatchOne(): void
    {
        if ($this->availableUnits <= 0) {
            throw new DomainException('No hay unidades disponibles de este equipo.');
        }
        $this->availableUnits--;
    }

    /** Devuelve una unidad; nunca supera el total (CA-07.3, RN-1). */
    public function returnOne(): void
    {
        if ($this->availableUnits >= $this->totalUnits) {
            throw new DomainException('Las unidades disponibles no pueden superar el total.');
        }
        $this->availableUnits++;
    }

    /**
     * Cambia el total y ajusta las disponibles en la misma diferencia; nunca deja disponibles
     * negativas (CA-03.3).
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

    /** Baja lógica: marca inactivo conservando el equipo (ADR-003, RN-5). */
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
