<?php

declare(strict_types=1);

use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;
use App\Domain\Shared\DomainException;

/**
 * Test 3 of plan §3. A loan carries 1 to 2 lines and does not repeat the same equipment
 * (CA-06.1, CA-06.2).
 */

function lineForEquipment(int $equipmentId): LoanLine
{
    return LoanLine::forLoan(
        equipmentId: $equipmentId,
        equipmentName: "Equipo $equipmentId",
        equipmentReference: "REF-$equipmentId",
        categoryName: 'Cámaras',
        loanedAt: new DateTimeImmutable('2026-11-01T10:00:00', new DateTimeZone('UTC')),
    );
}

function loanWithLines(array $lines): Loan
{
    return new Loan(
        id: null,
        teacherId: 7,
        createdBy: 3,
        loanedAt: new DateTimeImmutable('2026-11-01T10:00:00', new DateTimeZone('UTC')),
        lines: $lines,
    );
}

it('accepts a loan of one line', function () {
    $loan = loanWithLines([lineForEquipment(1)]);

    expect($loan->lines())->toHaveCount(1);
});

it('accepts a loan of two lines of different equipment', function () {
    $loan = loanWithLines([lineForEquipment(1), lineForEquipment(2)]);

    expect($loan->lines())->toHaveCount(2);
});

it('rejects a loan with no lines', function () {
    expect(fn () => loanWithLines([]))->toThrow(DomainException::class);
});

it('rejects a loan with more than two lines', function () {
    expect(fn () => loanWithLines([lineForEquipment(1), lineForEquipment(2), lineForEquipment(3)]))
        ->toThrow(DomainException::class);
});

it('rejects repeating the same equipment in a loan', function () {
    expect(fn () => loanWithLines([lineForEquipment(1), lineForEquipment(1)]))
        ->toThrow(DomainException::class);
});
