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
 * HU-06 · Registrar un préstamo, el caso crítico (CA-06.2…06.6). Atomicidad, tope de 2 sin devolver,
 * sin vencidos para pedir, descuento de unidades y congelado. Todo con dobles en memoria.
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

    // Siembra un equipo de la categoría 1 (Cámaras) con `total` unidades.
    $this->seedEquipment = function (string $reference, int $total): Equipment {
        return $this->equipment->save(
            Equipment::create('Cámara Sony', Reference::fromInput($reference), 1, $total)
        );
    };
});

it('registra el préstamo, descuenta una unidad y congela los datos del equipo', function (): void {
    $equipment = ($this->seedEquipment)('cam-1', 2);

    $loan = $this->service->handle((int) $this->teacher->id(), 1, [(int) $equipment->id()]);

    expect($loan->id())->not->toBeNull()
        ->and($loan->lines())->toHaveCount(1);

    $line = $loan->lines()[0];
    expect($line->equipmentName())->toBe('Cámara Sony')
        ->and($line->equipmentReference())->toBe('CAM-1')
        ->and($line->categoryName())->toBe('Cámaras')
        ->and($line->dueAt()->format('c'))->toBe($this->clock->now()->add(new DateInterval('P3D'))->format('c'));

    // La unidad quedó descontada en el catálogo.
    expect($this->equipment->findActiveById((int) $equipment->id())->availableUnits())->toBe(1);
});

it('es atómico: si la segunda línea se queda sin unidades, no descuenta la primera ni registra nada', function (): void {
    $withStock = ($this->seedEquipment)('cam-1', 2);
    $empty = ($this->seedEquipment)('cam-2', 1);
    $this->equipment->decrementAvailable((int) $empty->id()); // disponibles: 0

    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) $withStock->id(), (int) $empty->id()],
    ))->toThrow(ConflictException::class, 'No hay unidades disponibles');

    // CA-06.3: la primera unidad vuelve a estar disponible y no quedó ningún préstamo.
    expect($this->equipment->findActiveById((int) $withStock->id())->availableUnits())->toBe(2)
        ->and($this->loans->findById(1))->toBeNull()
        ->and($this->loans->countOpenLinesForTeacher((int) $this->teacher->id()))->toBe(0);
});

it('rechaza un único equipo sin unidades y no registra nada', function (): void {
    $empty = ($this->seedEquipment)('cam-1', 1);
    $this->equipment->decrementAvailable((int) $empty->id()); // disponibles: 0

    expect(fn () => $this->service->handle((int) $this->teacher->id(), 1, [(int) $empty->id()]))
        ->toThrow(ConflictException::class, 'No hay unidades disponibles');

    expect($this->loans->countOpenLinesForTeacher((int) $this->teacher->id()))->toBe(0);
});

it('no deja a un docente con más de dos equipos sin devolver', function (): void {
    $this->service->handle((int) $this->teacher->id(), 1, [(int) ($this->seedEquipment)('cam-1', 5)->id()]);
    $this->service->handle((int) $this->teacher->id(), 1, [(int) ($this->seedEquipment)('cam-2', 5)->id()]);

    // Ya tiene 2 sin devolver; un tercero rompe el tope (CA-06.4, 422 con el conteo actual).
    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) ($this->seedEquipment)('cam-3', 5)->id()],
    ))->toThrow(ValidationException::class, 'no puede tener más de 2 equipos sin devolver');
});

it('no deja pedir a un docente con algún equipo vencido', function (): void {
    $this->service->handle((int) $this->teacher->id(), 1, [(int) ($this->seedEquipment)('cam-1', 5)->id()]);

    // Pasan 4 días: la línea queda vencida (plazo de 3). Pedir otro se rechaza (CA-06.5, 409).
    $this->clock->advance('P4D');

    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) ($this->seedEquipment)('cam-2', 5)->id()],
    ))->toThrow(ConflictException::class, 'vencidos');
});

it('rechaza repetir el mismo equipo en un préstamo', function (): void {
    $equipment = ($this->seedEquipment)('cam-1', 5);

    expect(fn () => $this->service->handle(
        (int) $this->teacher->id(),
        1,
        [(int) $equipment->id(), (int) $equipment->id()],
    ))->toThrow(ValidationException::class, 'No se puede repetir el mismo equipo');
});

it('rechaza un docente inexistente', function (): void {
    $equipment = ($this->seedEquipment)('cam-1', 5);

    expect(fn () => $this->service->handle(999, 1, [(int) $equipment->id()]))
        ->toThrow(NotFoundException::class, 'El docente no existe.');
});
