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
 * Registers the return of **one** line (HU-07). It marks `returned_at` and adds 1 to the available
 * count, both in a transaction. The mark is **atomic** (CA-07.2): if the line was already returned,
 * {@see LoanRepository::markLineReturned()} reports that it did not change it, a 409 is thrown and
 * the unit is **never** added twice. When all lines are returned, the loan shows as closed
 * (CA-07.4), a state that is computed, not stored.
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
