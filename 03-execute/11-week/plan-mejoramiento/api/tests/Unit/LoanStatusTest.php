<?php

declare(strict_types=1);

use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;
use App\Domain\Loan\LoanStatus;

/**
 * Prueba 5 del plan §3. El estado del préstamo se calcula desde las líneas (Art. VII, CA-08.1):
 * todas devueltas → cerrado; alguna vencida → vencido; en otro caso → abierto. Una línea devuelta
 * nunca cuenta como vencida.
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

it('está abierto cuando ninguna línea venció ni se devolvió', function () use ($now) {
    // Prestado el 19 → vence el 22, aún no llega el ahora (20).
    $loan = loanOf([lineLoanedAt(1, '2026-11-19T10:00:00')]);

    expect($loan->status($now))->toBe(LoanStatus::Open);
});

it('está vencido cuando alguna línea sin devolver pasó su vencimiento', function () use ($now) {
    // Prestado el 10 → vence el 13, ya pasó.
    $loan = loanOf([lineLoanedAt(1, '2026-11-10T10:00:00')]);

    expect($loan->status($now))->toBe(LoanStatus::Overdue);
});

it('mezcla una línea abierta y una vencida como vencido', function () use ($now) {
    $loan = loanOf([
        lineLoanedAt(1, '2026-11-19T10:00:00'),
        lineLoanedAt(2, '2026-11-10T10:00:00'),
    ]);

    expect($loan->status($now))->toBe(LoanStatus::Overdue);
});

it('está cerrado cuando todas las líneas están devueltas', function () use ($now) {
    $line = lineLoanedAt(1, '2026-11-19T10:00:00');
    $line->markReturned($now);

    $loan = loanOf([$line]);

    expect($loan->status($now))->toBe(LoanStatus::Closed);
});

it('no cuenta como vencida una línea devuelta aunque pasara su vencimiento', function () use ($now) {
    // Línea vencida (prestada el 10, venció el 13) pero devuelta: el préstamo queda cerrado.
    $line = lineLoanedAt(1, '2026-11-10T10:00:00');
    $line->markReturned($now);

    $loan = loanOf([$line]);

    expect($loan->status($now))->toBe(LoanStatus::Closed);
});
