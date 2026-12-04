<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Query\Paginated;
use App\Domain\Catalog\Equipment;

/**
 * Persistence port for equipment (architecture §2). It speaks in domain entities, never in Eloquent
 * models. Decrementing and returning a unit are **atomic** (a conditional UPDATE in the adapter):
 * that is where the last-unit concurrency rests (RNF-2, ADR-002).
 */
interface EquipmentRepository
{
    /** Creates or updates the equipment and returns it with its assigned id. */
    public function save(Equipment $equipment): Equipment;

    /** The active equipment with that id, or `null` if it does not exist or is retired (CA-04.3). */
    public function findActiveById(int $id): ?Equipment;

    /** The equipment with that id even if retired (for lines of past loans). */
    public function findById(int $id): ?Equipment;

    /**
     * Paginated search of **active** equipment by partial text in name or reference and category,
     * ordered by name (CA-04.1, CA-04.2).
     *
     * @return Paginated<Equipment>
     */
    public function search(?string $text, ?int $categoryId, int $page, int $size): Paginated;

    /**
     * Decrements a unit atomically: `true` if one was available and was decremented, `false` if no
     * units were left (CA-06.3). Only one borrower wins the last unit (RNF-2).
     */
    public function decrementAvailable(int $equipmentId): bool;

    /** Returns a unit; the database prevents exceeding the total (CA-07.3). */
    public function incrementAvailable(int $equipmentId): void;
}
