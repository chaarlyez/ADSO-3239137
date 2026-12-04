<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;

/**
 * Persistence port for loans (architecture §2). It stores the header and its lines together and
 * offers the queries that the cross-aggregate rules need (CA-06.4, CA-06.5). The creation
 * transaction is coordinated by `TransactionManager`; here it only writes and reads.
 */
interface LoanRepository
{
    /** Stores the loan with its lines (frozen and with `due_at`) and returns it with ids. */
    public function save(Loan $loan): Loan;

    /** The loan with its lines, or `null` if it does not exist (HU-08). */
    public function findById(int $id): ?Loan;

    /** The line with that id, or `null` if it does not exist (for the return, HU-07). */
    public function findLineById(int $id): ?LoanLine;

    /**
     * Marks the return atomically: `true` if the line was unreturned and was marked, `false` if it
     * was already returned (CA-07.2). It never adds a unit twice.
     */
    public function markLineReturned(int $lineId, \DateTimeImmutable $at): bool;

    /** How many items the teacher has unreturned, for the cap of 2 (CA-06.4). */
    public function countOpenLinesForTeacher(int $teacherId): int;

    /** Whether the teacher has any overdue unreturned line relative to `now` (CA-06.5). */
    public function hasOverdueLinesForTeacher(int $teacherId, \DateTimeImmutable $now): bool;

    /** Whether the equipment has open lines; blocks its logical deletion (CA-03.5). */
    public function equipmentHasOpenLines(int $equipmentId): bool;
}
