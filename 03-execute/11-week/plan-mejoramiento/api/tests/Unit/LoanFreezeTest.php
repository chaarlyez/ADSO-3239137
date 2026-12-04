<?php

declare(strict_types=1);

use App\Domain\Loan\LoanLine;

/**
 * Test 4 of plan §3. The line freezes the name, reference and category name at the instant of the
 * loan, and sets `due_at = loaned_at + 3 days` (CA-06.6, RN-4, Art. VIII).
 */

it('freezes the equipment data at the instant of the loan', function () {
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

it('sets the due date to three days after the loan', function () {
    $loanedAt = new DateTimeImmutable('2026-11-10T14:30:00', new DateTimeZone('UTC'));

    $line = LoanLine::forLoan(1, 'Cámara', 'CAM-001', 'Cámaras', $loanedAt);

    expect($line->dueAt()->format(DATE_ATOM))
        ->toBe('2026-11-13T14:30:00+00:00');
});

it('is born not returned', function () {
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
