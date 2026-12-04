<?php

declare(strict_types=1);

use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;
use App\Domain\Loan\LoanStatus;

/**
 * Test 5 of plan §3. The loan status is computed from the lines (Art. VII, CA-08.1): all returned →
 * closed; any overdue → overdue; otherwise → open. A returned line never counts as overdue.
 */

$now = new DateTimeImmutable('2026-11-20T10:00:00', new DateTimeZone('UTC'));

function lineLoanedAt(int $equipmentId, string $loanedAt): LoanLine
{
    return LoanLine::forLoan(
        $equipmentId,
        "Equipo $equipmentId",
        "REF-$equipmentId",
        'Cámaras',
        new DateTimeImmutable($loanedAt, new DateTimeZone('UTC')),
    );
}

function loanOf(array $lines): Loan
{
    return new Loan(
        id: 1,
        teacherId: 7,
        createdBy: 3,
        loanedAt: new DateTimeImmutable('2026-11-10T10:00:00', new DateTimeZone('UTC')),
        lines: $lines,
    );
}

it('is open when no line is overdue or returned', function () use ($now) {
    // Loaned on the 19th → due on the 22nd, now (20th) has not reached it yet.
    $loan = loanOf([lineLoanedAt(1, '2026-11-19T10:00:00')]);

    expect($loan->status($now))->toBe(LoanStatus::Open);
});

it('is overdue when some unreturned line passed its due date', function () use ($now) {
    // Loaned on the 10th → due on the 13th, already passed.
    $loan = loanOf([lineLoanedAt(1, '2026-11-10T10:00:00')]);

    expect($loan->status($now))->toBe(LoanStatus::Overdue);
});

it('mixes an open line and an overdue one as overdue', function () use ($now) {
    $loan = loanOf([
        lineLoanedAt(1, '2026-11-19T10:00:00'),
        lineLoanedAt(2, '2026-11-10T10:00:00'),
    ]);

    expect($loan->status($now))->toBe(LoanStatus::Overdue);
});

it('is closed when all lines are returned', function () use ($now) {
    $line = lineLoanedAt(1, '2026-11-19T10:00:00');
    $line->markReturned($now);

    $loan = loanOf([$line]);

    expect($loan->status($now))->toBe(LoanStatus::Closed);
});

it('does not count a returned line as overdue even if it passed its due date', function () use ($now) {
    // Overdue line (loaned on the 10th, due on the 13th) but returned: the loan is closed.
    $line = lineLoanedAt(1, '2026-11-10T10:00:00');
    $line->markReturned($now);

    $loan = loanOf([$line]);

    expect($loan->status($now))->toBe(LoanStatus::Closed);
});
