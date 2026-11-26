<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\EquipmentRepository;
use App\Application\Query\Paginated;
use App\Domain\Catalog\Equipment;

/**
 * Repositorio de equipos en memoria. El descuento y la devolución de una unidad mutan la entidad
 * guardada, igual que el UPDATE condicional del adaptador real (CA-06.3, CA-07.3). Es
 * {@see Snapshotable}: la foto y la restauración clonan las entidades para que una transacción que
 * lanza deje las unidades como estaban (atomicidad del préstamo).
 */
final class InMemoryEquipmentRepository implements EquipmentRepository, Snapshotable
{
    /** @var array<int, Equipment> */
    private array $equipment = [];
    private int $nextId = 1;

    public function save(Equipment $equipment): Equipment
    {
        $id = $equipment->id() ?? $this->nextId++;
        $stored = new Equipment(
            $id,
            $equipment->name(),
            $equipment->reference(),
            $equipment->categoryId(),
            $equipment->totalUnits(),
            $equipment->availableUnits(),
            $equipment->photoKey(),
            $equipment->deletedAt(),
        );
        $this->equipment[$id] = $stored;

        return $stored;
    }

    public function findActiveById(int $id): ?Equipment
    {
        $equipment = $this->equipment[$id] ?? null;

        return $equipment !== null && $equipment->isActive() ? $equipment : null;
    }

    public function findById(int $id): ?Equipment
    {
        return $this->equipment[$id] ?? null;
    }

    public function search(?string $text, ?int $categoryId, int $page, int $size): Paginated
    {
        $matches = array_values(array_filter(
            $this->equipment,
            static function (Equipment $e) use ($text, $categoryId): bool {
                if (!$e->isActive()) {
                    return false;
                }
                if ($categoryId !== null && $e->categoryId() !== $categoryId) {
                    return false;
                }
                if ($text === null || $text === '') {
                    return true;
                }
                $needle = mb_strtolower($text);

                return str_contains(mb_strtolower($e->name()), $needle)
                    || str_contains(mb_strtolower((string) $e->reference()), $needle);
            }
        ));

        usort($matches, static fn (Equipment $a, Equipment $b) => $a->name() <=> $b->name());
        $slice = array_slice($matches, ($page - 1) * $size, $size);

        return new Paginated($slice, count($matches), $page, $size);
    }

    public function decrementAvailable(int $equipmentId): bool
    {
        $equipment = $this->equipment[$equipmentId] ?? null;
        if ($equipment === null || $equipment->availableUnits() <= 0) {
            return false;
        }
        $equipment->dispatchOne();

        return true;
    }

    public function incrementAvailable(int $equipmentId): void
    {
        $this->equipment[$equipmentId]?->returnOne();
    }

    public function snapshot(): mixed
    {
        $copy = [];
        foreach ($this->equipment as $id => $equipment) {
            $copy[$id] = clone $equipment;
        }

        return $copy;
    }

    public function restore(mixed $snapshot): void
    {
        /** @var array<int, Equipment> $snapshot */
        $this->equipment = $snapshot;
    }
}
