<?php

declare(strict_types=1);

use App\Domain\Loan\LoanLine;

/**
 * Prueba 6 del plan §3. Los días de retraso son `floor((now - due_at) / día)` sobre líneas sin
 * devolver y vencidas; en cualquier otro caso son 0 (CA-09.1).
 */

function lineDueOn(string $loanedAt): LoanLine
{
    // due_at = loaned_at + 3 días.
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

it('no tiene retraso antes del vencimiento', function () {
    // Vence el 13; el ahora es el 12.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-12T00:00:00')))->toBe(0);
});

it('redondea hacia abajo los días de retraso', function () {
    // Vence el 13 a las 00:00; el ahora es el 15 a las 12:00 → 2 días y medio → 2.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-15T12:00:00')))->toBe(2);
});

it('cuenta los días completos exactos', function () {
    // Vence el 13 a las 00:00; el ahora es el 15 a las 00:00 → 2 días justos.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-15T00:00:00')))->toBe(2);
});

it('no cuenta retraso en menos de un día pasado el vencimiento', function () {
    // Vence el 13 a las 00:00; el ahora es el 13 a las 23:00 → 23 h → 0.
    $line = lineDueOn('2026-11-10T00:00:00');

    expect($line->daysLate(at('2026-11-13T23:00:00')))->toBe(0);
});

it('no tiene retraso cuando la línea ya se devolvió', function () {
    $line = lineDueOn('2026-11-10T00:00:00');
    $line->markReturned(at('2026-11-14T00:00:00'));

    expect($line->daysLate(at('2026-11-20T00:00:00')))->toBe(0);
});
