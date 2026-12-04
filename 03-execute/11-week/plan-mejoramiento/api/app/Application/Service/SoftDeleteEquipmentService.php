<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Port\Clock;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\LoanRepository;

/**
 * Retires an equipment item (CA-03.5, admin only). The deletion is **logical** (ADR-003, RN-5): the
 * item leaves the catalog but survives in past loans. An item with open loans is not retired (409).
 * The instant of the deletion comes from the domain clock (RN-6, UTC).
 */
final readonly class SoftDeleteEquipmentService
{
    public function __construct(
        private EquipmentRepository $equipment,
        private LoanRepository $loans,
        private Clock $clock,
    ) {
    }

    public function handle(int $equipmentId): void
    {
        $equipment = $this->equipment->findActiveById($equipmentId);
        if ($equipment === null) {
            throw new NotFoundException('El equipo no existe o ya fue dado de baja.');
        }
        if ($this->loans->equipmentHasOpenLines($equipmentId)) {
            throw new ConflictException('No se puede dar de baja un equipo con préstamos abiertos.');
        }

        $equipment->softDelete($this->clock->now());
        $this->equipment->save($equipment);
    }
}
