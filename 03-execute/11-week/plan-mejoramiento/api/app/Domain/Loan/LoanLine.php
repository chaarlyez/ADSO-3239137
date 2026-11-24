<?php

declare(strict_types=1);

namespace App\Domain\Loan;

use App\Domain\Shared\DomainException;

/**
 * Una línea de préstamo (data-model §7). Presta **una** unidad de un equipo y **congela** su
 * nombre, referencia y nombre de categoría del instante del préstamo (RN-4, Art. VIII, ADR-004):
 * el reporte lee de aquí, no del catálogo vivo. El vencimiento es `loanedAt + 3 días` (CA-06.6).
 * No guarda estado ni días de retraso: se calculan (Art. VII).
 */
final class LoanLine
{
    /** Plazo de préstamo en días (RN-2). */
    public const LOAN_DAYS = 3;

    private const SECONDS_PER_DAY = 86400;

    public function __construct(
        private ?int $id,
        private int $equipmentId,
        private string $equipmentName,
        private string $equipmentReference,
        private string $categoryName,
        private \DateTimeImmutable $dueAt,
        private ?\DateTimeImmutable $returnedAt = null,
    ) {
    }

    /**
     * Crea la línea de un equipo congelando sus datos y fijando el vencimiento a `loanedAt + 3
     * días` (CA-06.6). El nombre, la referencia y la categoría se copian tal cual: a partir de
     * aquí no siguen al catálogo (Art. VIII).
     */
    public static function forLoan(
        int $equipmentId,
        string $equipmentName,
        string $equipmentReference,
        string $categoryName,
        \DateTimeImmutable $loanedAt,
    ): self {
        return new self(
            null,
            $equipmentId,
            $equipmentName,
            $equipmentReference,
            $categoryName,
            $loanedAt->add(new \DateInterval('P' . self::LOAN_DAYS . 'D')),
            null,
        );
    }

    /** Marca la devolución; devolver dos veces lanza y nunca suma unidad dos veces (CA-07.2). */
    public function markReturned(\DateTimeImmutable $at): void
    {
        if ($this->returnedAt !== null) {
            throw new DomainException('La línea ya fue devuelta.');
        }
        $this->returnedAt = $at;
    }

    public function isReturned(): bool
    {
        return $this->returnedAt !== null;
    }

    /** Sin devolver y con vencimiento ya pasado respecto de `now` (data-model §8). */
    public function isOverdue(\DateTimeImmutable $now): bool
    {
        return $this->returnedAt === null && $this->dueAt < $now;
    }

    public function status(\DateTimeImmutable $now): LineStatus
    {
        if ($this->returnedAt !== null) {
            return LineStatus::Returned;
        }

        return $this->dueAt < $now ? LineStatus::Overdue : LineStatus::Open;
    }

    /** Días de retraso = floor((now - dueAt) / día) sobre líneas sin devolver y vencidas (CA-09.1). */
    public function daysLate(\DateTimeImmutable $now): int
    {
        if (!$this->isOverdue($now)) {
            return 0;
        }

        return intdiv($now->getTimestamp() - $this->dueAt->getTimestamp(), self::SECONDS_PER_DAY);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function equipmentId(): int
    {
        return $this->equipmentId;
    }

    public function equipmentName(): string
    {
        return $this->equipmentName;
    }

    public function equipmentReference(): string
    {
        return $this->equipmentReference;
    }

    public function categoryName(): string
    {
        return $this->categoryName;
    }

    public function dueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function returnedAt(): ?\DateTimeImmutable
    {
        return $this->returnedAt;
    }
}
