<?php

declare(strict_types=1);

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Exception\ValidationException;
use App\Application\Service\LendEquipmentService;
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
 * HU-06 · Register a loan, the critical case (CA-06.2…06.6). Atomicity, cap of 2 unreturned, no
 * overdue items to borrow, unit decrement and freezing. All with in-memory doubles.
 */
beforeEach(function (): void {
    $this->equipment = new InMemoryEquipmentRepository();
    $this->loans = new InMemoryLoanRepository();
    $this->teachers = new InMemoryTeacherRepository();
    $this->clock = FixedClock::at('2026-11-25T10:00:00');
    $this->tx = new SnapshotTransactionManager($this->equipment, $this->loans);

    $this->service = new LendEquipmentService(
        $this->equipment,
        $this->loans,
        $this->teachers,
        new InMemoryCategoryRepository(),
        $this->clock,
        $this->tx,
    );

    $this->teacher = $this->teachers->save(new Teacher(null, 'Laura Gómez', '1075123456'));

    // Seeds an equipment item of category 1 (Cámaras) with `total` units.
    $this->seedEquipment = function (string $reference, int $total): Equipment {
        return $this->equipment->save(
            Equipment::create('Cámara Sony', Reference::fromInput($reference), 1, $total)
        );
    };
});

it('registers the loan, decrements one unit and freezes the equipment data', function (): void {
    $equipment = ($this->seedEquipment)('cam-1', 2);

    $loan = $this->service->handle((int) $this->teacher->id(), 1, [(int) $equipment->id()]);

    expect($loan->id())->not->toBeNull()
        ->and($loan->lines())->toHaveCount(1);

    $line = $loan->lines()[0];
    expect($line->equipmentName())->toBe('Cámara Sony')
        ->and($line->equipmentReference())->toBe('CAM-1')
        ->and($line->categoryName())->toBe('Cámaras')
        ->and($line->dueAt()->format('c'))->toBe($this->clock->now()->add(new DateInterval('P3D'))->format('c'));

    // The unit was decremented in the catalog.
    expect($this->equipment->findActiveById((int) $equipment->id())->availableUnits())->toBe(1);
});

it('is atomic: if the second line runs out of units, it neither decrements the first nor records anything', function (): void {
    $withStock = ($this->seedEquipment)('cam-1', 2);
    $empty = ($this->seedEquipment)('cam-2', 1);
    $this->equipment->decrementAvailable((int) $empty->id()); // available: 0

    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) $withStock->id(), (int) $empty->id()],
    ))->toThrow(ConflictException::class, 'No hay unidades disponibles');

    // CA-06.3: the first unit is available again and no loan was left.
    expect($this->equipment->findActiveById((int) $withStock->id())->availableUnits())->toBe(2)
        ->and($this->loans->findById(1))->toBeNull()
        ->and($this->loans->countOpenLinesForTeacher((int) $this->teacher->id()))->toBe(0);
});

it('rejects a single equipment item with no units and records nothing', function (): void {
    $empty = ($this->seedEquipment)('cam-1', 1);
    $this->equipment->decrementAvailable((int) $empty->id()); // available: 0

    expect(fn () => $this->service->handle((int) $this->teacher->id(), 1, [(int) $empty->id()]))
        ->toThrow(ConflictException::class, 'No hay unidades disponibles');

    expect($this->loans->countOpenLinesForTeacher((int) $this->teacher->id()))->toBe(0);
});

it('does not leave a teacher with more than two unreturned items', function (): void {
    $this->service->handle((int) $this->teacher->id(), 1, [(int) ($this->seedEquipment)('cam-1', 5)->id()]);
    $this->service->handle((int) $this->teacher->id(), 1, [(int) ($this->seedEquipment)('cam-2', 5)->id()]);

    // Already has 2 unreturned; a third breaks the cap (CA-06.4, 422 with the current count).
    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) ($this->seedEquipment)('cam-3', 5)->id()],
    ))->toThrow(ValidationException::class, 'no puede tener más de 2 equipos sin devolver');
});

it('does not let a teacher with some overdue item borrow', function (): void {
    $this->service->handle((int) $this->teacher->id(), 1, [(int) ($this->seedEquipment)('cam-1', 5)->id()]);

    // 4 days pass: the line becomes overdue (3-day term). Borrowing another is rejected (CA-06.5, 409).
    $this->clock->advance('P4D');

    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) ($this->seedEquipment)('cam-2', 5)->id()],
    ))->toThrow(ConflictException::class, 'vencidos');
});

it('rejects repeating the same equipment in a loan', function (): void {
    $equipment = ($this->seedEquipment)('cam-1', 5);

    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) $equipment->id(), (int) $equipment->id()],
    ))->toThrow(ValidationException::class, 'No se puede repetir el mismo equipo');
});

it('rejects a nonexistent teacher', function (): void {
    $equipment = ($this->seedEquipment)('cam-1', 5);

    expect(fn () => $this->service->handle(999, 1, [(int) $equipment->id()]))
        ->toThrow(NotFoundException::class, 'El docente no existe.');
});
