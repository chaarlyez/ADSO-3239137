<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Port\Clock;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\LoanRepository;
use App\Application\Port\TransactionManager;

/**
 * Registra la devolución de **una** línea (HU-07). Marca `returned_at` y suma 1 a las disponibles,
 * ambas cosas en una transacción. La marca es **atómica** (CA-07.2): si la línea ya estaba devuelta,
 * {@see LoanRepository::markLineReturned()} responde que no la cambió, se lanza 409 y **nunca** se
 * suma la unidad dos veces. Cuando todas las líneas quedan devueltas, el préstamo figura cerrado
 * (CA-07.4), estado que se calcula, no se guarda.
 */
final readonly class ReturnLineService
{
    public function __construct(
        private LoanRepository $loans,
        private EquipmentRepository $equipment,
        private Clock $clock,
        private TransactionManager $tx,
    ) {
    }

    public function handle(int $lineId): void
    {
        $line = $this->loans->findLineById($lineId);
        if ($line === null) {
            throw new NotFoundException('La línea de préstamo no existe.');
        }

        $now = $this->clock->now();

        $this->tx->run(function () use ($line, $lineId, $now): void {
            if (!$this->loans->markLineReturned($lineId, $now)) {
                throw new ConflictException('La línea ya fue devuelta.');
            }

            $this->equipment->incrementAvailable($line->equipmentId());
        });
    }
}
