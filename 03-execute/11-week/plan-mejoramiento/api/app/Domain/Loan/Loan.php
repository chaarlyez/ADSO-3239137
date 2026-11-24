<?php

declare(strict_types=1);

namespace App\Domain\Loan;

use App\Domain\Shared\DomainException;

/**
 * Raíz del agregado préstamo (architecture §4). Nace con 1 o 2 líneas, sin repetir equipo
 * (CA-06.1, CA-06.2), y es inmutable salvo por la devolución de una línea (CA-06.7). Su estado se
 * **calcula** desde las líneas (Art. VII): no hay columna `status`.
 *
 * Las reglas que cruzan agregados —máximo 2 equipos sin devolver por docente (CA-06.4) y «sin
 * vencidos para pedir» (CA-06.5)— las coordina `LendEquipmentService`, no esta raíz.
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
     * Estado calculado (CA-08.1): todas las líneas devueltas → cerrado; alguna vencida →
     * vencido; en otro caso → abierto. Una línea devuelta nunca cuenta como vencida.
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
