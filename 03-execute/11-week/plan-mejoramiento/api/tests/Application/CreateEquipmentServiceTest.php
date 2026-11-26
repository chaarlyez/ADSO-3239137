<?php

declare(strict_types=1);

use App\Application\Exception\NotFoundException;
use App\Application\Service\ChangeEquipmentTotalService;
use App\Application\Service\CreateEquipmentService;
use App\Domain\Shared\DomainException;
use Tests\Support\FakePhotoStorage;
use Tests\Support\InMemoryCategoryRepository;
use Tests\Support\InMemoryEquipmentRepository;

/**
 * HU-03 · Gestionar equipos (CA-03.1, CA-03.2, CA-03.3, CA-03.4). El id 1 es «Cámaras» en la semilla.
 */
beforeEach(function (): void {
    $this->equipment = new InMemoryEquipmentRepository();
    $this->photos = new FakePhotoStorage();
    $this->create = new CreateEquipmentService(
        $this->equipment,
        new InMemoryCategoryRepository(),
        $this->photos,
    );
    $this->changeTotal = new ChangeEquipmentTotalService($this->equipment);
});

it('arranca las unidades disponibles iguales al total', function (): void {
    $equipment = $this->create->handle('Cámara Sony A7', 'cam-a7', 1, 4);

    expect($equipment->totalUnits())->toBe(4)
        ->and($equipment->availableUnits())->toBe(4)
        ->and($equipment->id())->not->toBeNull();
});

it('normaliza la referencia a mayúsculas y recortada', function (): void {
    $equipment = $this->create->handle('Cámara', '  cam-a7  ', 1, 2);

    expect((string) $equipment->reference())->toBe('CAM-A7');
});

it('guarda la foto como clave opaca cuando se envía', function (): void {
    $equipment = $this->create->handle('Cámara', 'cam-a7', 1, 2, 'bytes-jpg', 'jpg');

    expect($equipment->photoKey())->not->toBeNull()
        ->and($this->photos->stored)->toHaveCount(1);
});

it('deja la foto en null cuando no se envía', function (): void {
    $equipment = $this->create->handle('Cámara', 'cam-a7', 1, 2);

    expect($equipment->photoKey())->toBeNull();
});

it('rechaza una categoría inexistente', function (): void {
    expect(fn () => $this->create->handle('Cámara', 'cam-a7', 99, 2))
        ->toThrow(NotFoundException::class, 'La categoría indicada no existe.');
});

it('ajusta las disponibles al cambiar el total sin dejarlas negativas', function (): void {
    $equipment = $this->create->handle('Cámara', 'cam-a7', 1, 5);

    // Subir el total sube las disponibles en la misma diferencia (CA-03.3).
    $grown = $this->changeTotal->handle((int) $equipment->id(), 8);
    expect($grown->totalUnits())->toBe(8)->and($grown->availableUnits())->toBe(8);

    // Bajar por debajo de lo prestado dejaría disponibles negativas: se rechaza (422 de dominio).
    $this->equipment->decrementAvailable((int) $equipment->id()); // disponibles: 7 de 8
    $this->equipment->decrementAvailable((int) $equipment->id()); // disponibles: 6 de 8
    expect(fn () => $this->changeTotal->handle((int) $equipment->id(), 1))
        ->toThrow(DomainException::class);
});
