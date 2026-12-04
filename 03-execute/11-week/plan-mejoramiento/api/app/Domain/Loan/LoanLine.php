<?php

declare(strict_types=1);

namespace App\Domain\Loan;

use App\Domain\Shared\DomainException;

/**
 * A loan line (data-model §7). It lends **one** unit of an equipment item and **freezes** its name,
 * reference and category name at the instant of the loan (RN-4, Art. VIII, ADR-004): the report
 * reads from here, not from the live catalog. The due date is `loanedAt + 3 days` (CA-06.6). It
 * stores neither status nor days late: they are computed (Art. VII).
 */
final class LoanLine
{
    /** Loan term in days (RN-2). */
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
     * Creates the line of an equipment item, freezing its data and setting the due date to
     * `loanedAt + 3 days` (CA-06.6). The name, reference and category are copied as is: from here on
     * they do not follow the catalog (Art. VIII).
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

    /** Marks the return; returning twice throws and never adds a unit twice (CA-07.2). */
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

    /** Unreturned and with a due date already passed relative to `now` (data-model §8). */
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

    /** Days late = floor((now - dueAt) / day) over unreturned and overdue lines (CA-09.1). */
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
