<?php

declare(strict_types=1);

use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;
use App\Domain\Shared\DomainException;

/**
 * Prueba 3 del plan §3. Un préstamo trae de 1 a 2 líneas y no repite el mismo equipo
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

it('acepta un préstamo de una línea', function () {
    $loan = loanWithLines([lineForEquipment(1)]);

    expect($loan->lines())->toHaveCount(1);
});

it('acepta un préstamo de dos líneas de equipos distintos', function () {
    $loan = loanWithLines([lineForEquipment(1), lineForEquipment(2)]);

    expect($loan->lines())->toHaveCount(2);
});

it('rechaza un préstamo sin líneas', function () {
    expect(fn () => loanWithLines([]))->toThrow(DomainException::class);
});

it('rechaza un préstamo con más de dos líneas', function () {
    expect(fn () => loanWithLines([lineForEquipment(1), lineForEquipment(2), lineForEquipment(3)]))
        ->toThrow(DomainException::class);
});

it('rechaza repetir el mismo equipo en un préstamo', function () {
    expect(fn () => loanWithLines([lineForEquipment(1), lineForEquipment(1)]))
        ->toThrow(DomainException::class);
});
