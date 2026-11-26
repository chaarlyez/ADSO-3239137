<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\NotFoundException;
use App\Application\Port\EquipmentRepository;
use App\Domain\Catalog\Equipment;

/**
 * Cambia el total de unidades de un equipo (CA-03.3). Ajusta las disponibles en la misma diferencia
 * y nunca las deja negativas; esa regla la aplica la entidad {@see Equipment::changeTotal()} y, si se
 * rompe, lanza una invariante de dominio (422). Sobre un equipo inexistente o dado de baja: 404.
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
