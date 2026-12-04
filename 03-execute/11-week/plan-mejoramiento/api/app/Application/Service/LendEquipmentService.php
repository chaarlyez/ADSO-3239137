<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Exception\ValidationException;
use App\Application\Port\CategoryRepository;
use App\Application\Port\Clock;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\LoanRepository;
use App\Application\Port\TeacherRepository;
use App\Application\Port\TransactionManager;
use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;

/**
 * Registers a loan (HU-06): the critical case of the system. It coordinates the cross-aggregate
 * rules —a maximum of 2 unreturned items per teacher (CA-06.4) and "no overdue items to borrow"
 * (CA-06.5)— that the {@see Loan} root cannot see on its own.
 *
 * It is **atomic** (CA-06.3): decrementing each unit and creating the header with its lines happen
 * inside a single transaction; if one line runs out of units, the transaction rolls back and
 * **nothing is recorded**. The decrement uses the repository's conditional UPDATE, which is where
 * the last-unit concurrency rests (RNF-2, ADR-002). Each line freezes the name, reference and
 * category name at the instant of the loan (CA-06.6, RN-4).
 */
final readonly class LendEquipmentService
{
    private const MAX_OPEN_PER_TEACHER = 2;

    public function __construct(
        private EquipmentRepository $equipment,
        private LoanRepository $loans,
        private TeacherRepository $teachers,
        private CategoryRepository $categories,
        private Clock $clock,
        private TransactionManager $tx,
    ) {
    }

    /**
     * @param list<int> $equipmentIds 1 to 2 distinct equipment items
     */
    public function handle(int $teacherId, int $createdBy, array $equipmentIds): Loan
    {
        if ($this->teachers->findById($teacherId) === null) {
            throw new NotFoundException('El docente no existe.');
        }

        $count = count($equipmentIds);
        if ($count < 1 || $count > self::MAX_OPEN_PER_TEACHER) {
            throw new ValidationException('Un préstamo debe tener 1 o 2 líneas.');
        }
        if (count(array_unique($equipmentIds)) !== $count) {
            throw new ValidationException('No se puede repetir el mismo equipo en un préstamo.');
        }

        $now = $this->clock->now();

        // CA-06.5: a teacher with overdue items cannot borrow another until returning them (409).
        if ($this->loans->hasOverdueLinesForTeacher($teacherId, $now)) {
            throw new ConflictException('El docente tiene equipos vencidos; debe devolverlos antes de pedir otro.');
        }

        // CA-06.4: the unreturned total (already open plus what is requested) cannot exceed 2 (422).
        $open = $this->loans->countOpenLinesForTeacher($teacherId);
        if ($open + $count > self::MAX_OPEN_PER_TEACHER) {
            throw new ValidationException(
                "Un docente no puede tener más de 2 equipos sin devolver (actualmente tiene {$open})."
            );
        }

        return $this->tx->run(function () use ($teacherId, $createdBy, $equipmentIds, $now): Loan {
            $lines = [];
            foreach ($equipmentIds as $equipmentId) {
                $equipment = $this->equipment->findActiveById($equipmentId);
                if ($equipment === null) {
                    throw new NotFoundException("El equipo {$equipmentId} no existe o fue dado de baja.");
                }

                // Atomic decrement: if someone else won the last unit, roll back everything already decremented.
                if (!$this->equipment->decrementAvailable($equipmentId)) {
                    throw new ConflictException("No hay unidades disponibles del equipo «{$equipment->name()}».");
                }

                $category = $this->categories->findById($equipment->categoryId());
                if ($category === null) {
                    throw new NotFoundException('La categoría del equipo no existe.');
                }

                $lines[] = LoanLine::forLoan(
                    (int) $equipment->id(),
                    $equipment->name(),
                    (string) $equipment->reference(),
                    $category->name(),
                    $now,
                );
            }

            $loan = new Loan(null, $teacherId, $createdBy, $now, $lines);

            return $this->loans->save($loan);
        });
    }
}
