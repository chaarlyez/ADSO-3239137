<?php

declare(strict_types=1);

use App\Domain\Loan\LoanLine;

/**
 * Test 6 of plan §3. The days late are `floor((now - due_at) / day)` over unreturned and overdue
 * lines; in any other case they are 0 (CA-09.1).
 */

function lineDueOn(string $loanedAt): LoanLine
{
    // due_at = loaned_at + 3 days.
    return LoanLine::forLoan(
        1,
        'Cámara',
        'CAM-001',
        'Cámaras',
        new DateTimeImmutable($loanedAt, new DateTimeZone('UTC')),
    );
}

function at(string $instant): DateTimeImmutable
{
    return new DateTimeImmutable($instant, new DateTimeZone('UTC'));
}

it('has no delay before the due date', function () {
    // Due on the 13th; now is the 12th.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-12T00:00:00')))->toBe(0);
});

it('rounds the days late down', function () {
    // Due on the 13th at 00:00; now is the 15th at 12:00 → 2 and a half days → 2.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-15T12:00:00')))->toBe(2);
});

it('counts exact whole days', function () {
    // Due on the 13th at 00:00; now is the 15th at 00:00 → exactly 2 days.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-15T00:00:00')))->toBe(2);
});

it('does not count delay in less than a day past the due date', function () {
    // Due on the 13th at 00:00; now is the 13th at 23:00 → 23 h → 0.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-13T23:00:00')))->toBe(0);
});

it('has no delay when the line was already returned', function () {
    $line = lineDueOn('2026-11-10T00:00:00');
    $line->markReturned(at('2026-11-14T00:00:00'));

    expect($line->daysLate(at('2026-11-20T00:00:00')))->toBe(0);
});
