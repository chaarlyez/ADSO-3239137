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
 * HU-03 · Manage equipment (CA-03.1, CA-03.2, CA-03.3, CA-03.4). Id 1 is the Cameras category in the seed.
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

it('starts the available units equal to the total', function (): void {
    $equipment = $this->create->handle('Cámara Sony A7', 'cam-a7', 1, 4);

    expect($equipment->totalUnits())->toBe(4)
        ->and($equipment->availableUnits())->toBe(4)
        ->and($equipment->id())->not->toBeNull();
});

it('normalizes the reference to uppercase and trimmed', function (): void {
    $equipment = $this->create->handle('Cámara', '  cam-a7  ', 1, 2);

    expect((string) $equipment->reference())->toBe('CAM-A7');
});

it('stores the photo as an opaque key when sent', function (): void {
    $equipment = $this->create->handle('Cámara', 'cam-a7', 1, 2, 'bytes-jpg', 'jpg');

    expect($equipment->photoKey())->not->toBeNull()
        ->and($this->photos->stored)->toHaveCount(1);
});

it('leaves the photo null when not sent', function (): void {
    $equipment = $this->create->handle('Cámara', 'cam-a7', 1, 2);

    expect($equipment->photoKey())->toBeNull();
});

it('rejects a nonexistent category', function (): void {
    expect(fn () => $this->create->handle('Cámara', 'cam-a7', 99, 2))
        ->toThrow(NotFoundException::class, 'La categoría indicada no existe.');
});

it('adjusts available when changing the total without leaving it negative', function (): void {
    $equipment = $this->create->handle('Cámara', 'cam-a7', 1, 5);

    // Raising the total raises available by the same difference (CA-03.3).
    $grown = $this->changeTotal->handle((int) $equipment->id(), 8);
    expect($grown->totalUnits())->toBe(8)->and($grown->availableUnits())->toBe(8);

    // Lowering below what is lent would leave available negative: it is rejected (domain 422).
    $this->equipment->decrementAvailable((int) $equipment->id()); // available: 7 of 8
    $this->equipment->decrementAvailable((int) $equipment->id()); // available: 6 of 8
    expect(fn () => $this->changeTotal->handle((int) $equipment->id(), 1))
        ->toThrow(DomainException::class);
});
