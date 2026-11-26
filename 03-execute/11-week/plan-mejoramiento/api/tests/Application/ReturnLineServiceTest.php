<?php

declare(strict_types=1);

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Service\LendEquipmentService;
use App\Application\Service\ReturnLineService;
use App\Domain\Catalog\Equipment;
use App\Domain\Catalog\Reference;
use App\Domain\Teacher\Teacher;
use Tests\Support\FixedClock;
use Tests\Support\InMemoryCategoryRepository;
use Tests\Support\InMemoryEquipmentRepository;
use Tests\Support\InMemoryLoanRepository;
use Tests\Support\InMemoryTeacherRepository;
use Tests\Support\SnapshotTransactionManager;

/**
 * HU-07 · Registrar una devolución (CA-07.1, CA-07.2). Devolver una vez suma 1; devolver dos veces
 * es conflicto y nunca suma la unidad dos veces.
 */
beforeEach(function (): void {
    $this->equipment = new InMemoryEquipmentRepository();
    $this->loans = new InMemoryLoanRepository();
    $teachers = new InMemoryTeacherRepository();
    $this->clock = FixedClock::at('2026-11-25T10:00:00');
    $tx = new SnapshotTransactionManager($this->equipment, $this->loans);

    $lend = new LendEquipmentService(
        $this->equipment,
        $this->loans,
        $teachers,
        new InMemoryCategoryRepository(),
        $this->clock,
        $tx,
    );
    $this->service = new ReturnLineService($this->loans, $this->equipment, $this->clock, $tx);

    $teacher = $teachers->save(new Teacher(null, 'Laura Gómez', '1075123456'));
    $this->equipmentItem = $this->equipment->save(
        Equipment::create('Cámara Sony', Reference::fromInput('cam-1'), 1, 2)
    );
    $loan = $lend->handle((int) $teacher->id(), 1, [(int) $this->equipmentItem->id()]);
    $this->lineId = (int) $loan->lines()[0]->id();
});

it('devuelve la línea y suma una unidad disponible', function (): void {
    // Tras prestar quedaban 1 de 2 disponibles; devolver repone a 2.
    expect($this->equipment->findActiveById((int) $this->equipmentItem->id())->availableUnits())->toBe(1);

    $this->service->handle($this->lineId);

    $line = $this->loans->findLineById($this->lineId);
    expect($line->isReturned())->toBeTrue()
        ->and($this->equipment->findActiveById((int) $this->equipmentItem->id())->availableUnits())->toBe(2);
});

it('devolver dos veces es conflicto y no suma la unidad dos veces', function (): void {
    $this->service->handle($this->lineId);

    expect(fn () => $this->service->handle($this->lineId))
        ->toThrow(ConflictException::class, 'La línea ya fue devuelta.');

    // CA-07.2 / CA-07.3: sigue en 2, nunca sube a 3.
    expect($this->equipment->findActiveById((int) $this->equipmentItem->id())->availableUnits())->toBe(2);
});

it('rechaza devolver una línea inexistente', function (): void {
    expect(fn () => $this->service->handle(999))
        ->toThrow(NotFoundException::class, 'La línea de préstamo no existe.');
});
