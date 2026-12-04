<?php

declare(strict_types=1);

namespace App\Domain\Loan;

use App\Domain\Shared\DomainException;

/**
 * Root of the loan aggregate (architecture §4). It is born with 1 or 2 lines, without repeating
 * equipment (CA-06.1, CA-06.2), and is immutable except for the return of a line (CA-06.7). Its
 * status is **computed** from the lines (Art. VII): there is no `status` column.
 *
 * The cross-aggregate rules —a maximum of 2 unreturned items per teacher (CA-06.4) and "no overdue
 * items to borrow" (CA-06.5)— are coordinated by `LendEquipmentService`, not by this root.
 */
final class Loan
{
    private const MIN_LINES = 1;
    private const MAX_LINES = 2;

    /** @var list<LoanLine> */
    private array $lines;

    /**
     * @param list<LoanLine> $lines
     */
    public function __construct(
        private ?int $id,
        private int $teacherId,
        private int $createdBy,
        private \DateTimeImmutable $loanedAt,
        array $lines,
    ) {
        $count = count($lines);
        if ($count < self::MIN_LINES || $count > self::MAX_LINES) {
            throw new DomainException('Un préstamo debe tener 1 o 2 líneas.');
        }

        $seen = [];
        foreach ($lines as $line) {
            if (!$line instanceof LoanLine) {
                throw new \InvalidArgumentException('Cada línea debe ser una LoanLine.');
            }
            $equipmentId = $line->equipmentId();
            if (isset($seen[$equipmentId])) {
                throw new DomainException('No se puede repetir el mismo equipo en un préstamo.');
            }
            $seen[$equipmentId] = true;
        }

        $this->lines = array_values($lines);
    }

    /**
     * Computed status (CA-08.1): all lines returned → closed; any overdue → overdue; otherwise →
     * open. A returned line never counts as overdue.
     */
    public function status(\DateTimeImmutable $now): LoanStatus
    {
        $allReturned = true;
        $anyOverdue = false;

        foreach ($this->lines as $line) {
            if ($line->isReturned()) {
                continue;
            }
            $allReturned = false;
            if ($line->isOverdue($now)) {
                $anyOverdue = true;
            }
        }

        if ($allReturned) {
            return LoanStatus::Closed;
        }

        return $anyOverdue ? LoanStatus::Overdue : LoanStatus::Open;
    }

    /** @return list<LoanLine> */
    public function lines(): array
    {
        return $this->lines;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function teacherId(): int
    {
        return $this->teacherId;
    }

    public function createdBy(): int
    {
        return $this->createdBy;
    }

    public function loanedAt(): \DateTimeImmutable
    {
        return $this->loanedAt;
    }
}
