<?php

declare(strict_types=1);

use App\Domain\Loan\LoanLine;

/**
 * Prueba 4 del plan §3. La línea congela nombre, referencia y nombre de categoría del instante
 * del préstamo, y fija `due_at = loaned_at + 3 días` (CA-06.6, RN-4, Art. VIII).
 */

it('congela los datos del equipo en el instante del préstamo', function () {
    $loanedAt = new DateTimeImmutable('2026-11-10T14:30:00', new DateTimeZone('UTC'));

    $line = LoanLine::forLoan(
        equipmentId: 42,
        equipmentName: 'Cámara Sony A7',
        equipmentReference: 'CAM-001',
        categoryName: 'Cámaras',
        loanedAt: $loanedAt,
    );

    expect($line->equipmentId())->toBe(42)
        ->and($line->equipmentName())->toBe('Cámara Sony A7')
        ->and($line->equipmentReference())->toBe('CAM-001')
        ->and($line->categoryName())->toBe('Cámaras');
});

it('fija el vencimiento a tres días después del préstamo', function () {
    $loanedAt = new DateTimeImmutable('2026-11-10T14:30:00', new DateTimeZone('UTC'));

    $line = LoanLine::forLoan(1, 'Cámara', 'CAM-001', 'Cámaras', $loanedAt);

    expect($line->dueAt()->format(DATE_ATOM))
        ->toBe('2026-11-13T14:30:00+00:00');
});

it('nace sin devolver', function () {
    $line = LoanLine::forLoan(
        1,
        'Cámara',
        'CAM-001',
        'Cámaras',
        new DateTimeImmutable('2026-11-10T14:30:00', new DateTimeZone('UTC')),
    );

    expect($line->isReturned())->toBeFalse()
        ->and($line->returnedAt())->toBeNull();
});
