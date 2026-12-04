<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\NotFoundException;
use App\Application\Port\EquipmentRepository;
use App\Domain\Catalog\Equipment;

/**
 * Looks up an active equipment item by id (CA-04.3). A nonexistent id or one of a retired item: 404.
 */
final readonly class GetEquipmentService
{
    public function __construct(private EquipmentRepository $equipment)
    {
    }

    public function handle(int $equipmentId): Equipment
    {
        $equipment = $this->equipment->findActiveById($equipmentId);
        if ($equipment === null) {
            throw new NotFoundException('El equipo no existe o fue dado de baja.');
        }

        return $equipment;
    }
}
