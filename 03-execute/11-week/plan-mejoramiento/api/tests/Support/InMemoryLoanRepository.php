<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\LoanRepository;
use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;

/**
 * Repositorio de préstamos en memoria. Al guardar asigna ids a la cabecera y a cada línea y las
 * indexa para la devolución (HU-07). La marca de devolución es idempotente: una línea ya devuelta
 * responde que no cambió, para que el servicio nunca sume la unidad dos veces (CA-07.2).
 *
 * Es {@see Snapshotable}: restaura la lista de préstamos a la de antes de la transacción, de modo
 * que un préstamo que falla a mitad no quede registrado (CA-06.3).
 */
final class InMemoryLoanRepository implements LoanRepository, Snapshotable
{
    /** @var array<int, Loan> */
    private array $loans = [];
    /** @var array<int, LoanLine> */
    private array $lineIndex = [];
    private int $nextLoanId = 1;
    private int $nextLineId = 1;

    public function save(Loan $loan): Loan
    {
        $loanId = $loan->id() ?? $this->nextLoanId++;

        $lines = [];
        foreach ($loan->lines() as $line) {
            $lineId = $line->id() ?? $this->nextLineId++;
            $stored = new LoanLine(
                $lineId,
                $line->equipmentId(),
                $line->equipmentName(),
                $line->equipmentReference(),
                $line->categoryName(),
                $line->dueAt(),
                $line->returnedAt(),
            );
            $lines[] = $stored;
            $this->lineIndex[$lineId] = $stored;
        }

        $stored = new Loan($loanId, $loan->teacherId(), $loan->createdBy(), $loan->loanedAt(), $lines);
        $this->loans[$loanId] = $stored;

        return $stored;
    }

    public function findById(int $id): ?Loan
    {
        return $this->loans[$id] ?? null;
    }

    public function findLineById(int $id): ?LoanLine
    {
        return $this->lineIndex[$id] ?? null;
    }

    public function markLineReturned(int $lineId, \DateTimeImmutable $at): bool
    {
        $line = $this->lineIndex[$lineId] ?? null;
        if ($line === null || $line->isReturned()) {
            return false;
        }
        $line->markReturned($at);

        return true;
    }

    public function countOpenLinesForTeacher(int $teacherId): int
    {
        $count = 0;
        foreach ($this->loans as $loan) {
            if ($loan->teacherId() !== $teacherId) {
                continue;
            }
            foreach ($loan->lines() as $line) {
                if (!$line->isReturned()) {
                    $count++;
                }
            }
        }

        return $count;
    }

    public function hasOverdueLinesForTeacher(int $teacherId, \DateTimeImmutable $now): bool
    {
        foreach ($this->loans as $loan) {
            if ($loan->teacherId() !== $teacherId) {
                continue;
            }
            foreach ($loan->lines() as $line) {
                if ($line->isOverdue($now)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function equipmentHasOpenLines(int $equipmentId): bool
    {
        foreach ($this->loans as $loan) {
            foreach ($loan->lines() as $line) {
                if ($line->equipmentId() === $equipmentId && !$line->isReturned()) {
                    return true;
                }
            }
        }

        return false;
    }

    public function snapshot(): mixed
    {
        return [
            'ids' => array_keys($this->loans),
            'nextLoanId' => $this->nextLoanId,
            'nextLineId' => $this->nextLineId,
        ];
    }

    public function restore(mixed $snapshot): void
    {
        $keep = array_flip($snapshot['ids']);
        foreach (array_keys($this->loans) as $id) {
            if (!isset($keep[$id])) {
                unset($this->loans[$id]);
            }
        }
        $this->lineIndex = [];
        foreach ($this->loans as $loan) {
            foreach ($loan->lines() as $line) {
                $this->lineIndex[(int) $line->id()] = $line;
            }
        }
        $this->nextLoanId = $snapshot['nextLoanId'];
        $this->nextLineId = $snapshot['nextLineId'];
    }
}
