<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\NotFoundException;
use App\Application\Port\EquipmentRepository;
use App\Domain\Catalog\Equipment;

/**
 * Changes the total number of units of an equipment item (CA-03.3). It adjusts the available count
 * by the same difference and never leaves it negative; that rule is applied by the
 * {@see Equipment::changeTotal()} entity and, if broken, throws a domain invariant (422). On a
 * nonexistent or retired equipment item: 404.
 */
final readonly class ChangeEquipmentTotalService
{
    public function __construct(private EquipmentRepository $equipment)
    {
    }

    public function handle(int $equipmentId, int $newTotal): Equipment
    {
        $equipment = $this->equipment->findActiveById($equipmentId);
        if ($equipment === null) {
            throw new NotFoundException('El equipo no existe o fue dado de baja.');
        }

        $equipment->changeTotal($newTotal);

        return $this->equipment->save($equipment);
    }
}
