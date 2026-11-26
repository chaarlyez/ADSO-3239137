<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Port\Clock;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\LoanRepository;

/**
 * Da de baja un equipo (CA-03.5, solo admin). La baja es **lógica** (ADR-003, RN-5): el equipo deja
 * el catálogo pero sobrevive en los préstamos pasados. Un equipo con préstamos abiertos no se da de
 * baja (409). El instante de la baja viene del reloj del dominio (RN-6, UTC).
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
