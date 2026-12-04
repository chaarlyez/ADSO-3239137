<?php

declare(strict_types=1);

use App\Domain\Catalog\Equipment;
use App\Domain\Catalog\Reference;
use App\Domain\Shared\DomainException;

/**
 * Test 1 of plan §3. Decrementing and returning units respect 0 ≤ available ≤ total (RN-1, V-1).
 * The same invariant lives in the database `CHECK` (Art. VI).
 */

function equipmentWith(int $total, ?int $available = null): Equipment
{
    return new Equipment(
        id: 1,
        name: 'Cámara Sony A7',
        reference: Reference::fromInput('CAM-001'),
        categoryId: 1,
        totalUnits: $total,
        availableUnits: $available ?? $total,
    );
}

it('starts with available equal to total on creation', function () {
    $equipment = Equipment::create('Cámara Sony A7', Reference::fromInput('CAM-001'), 1, 4);

    expect($equipment->totalUnits())->toBe(4)
        ->and($equipment->availableUnits())->toBe(4);
});

it('decrements one unit on lending', function () {
    $equipment = equipmentWith(total: 3);

    $equipment->dispatchOne();

    expect($equipment->availableUnits())->toBe(2);
});

it('does not lend when there are no available units', function () {
    $equipment = equipmentWith(total: 2, available: 0);

    expect(fn () => $equipment->dispatchOne())->toThrow(DomainException::class);
});

it('adds one unit on return', function () {
    $equipment = equipmentWith(total: 3, available: 1);

    $equipment->returnOne();

    expect($equipment->availableUnits())->toBe(2);
});

it('never leaves available above the total on return', function () {
    $equipment = equipmentWith(total: 2, available: 2);

    expect(fn () => $equipment->returnOne())->toThrow(DomainException::class);
});

it('rejects building with available out of range', function () {
    expect(fn () => equipmentWith(total: 2, available: 3))->toThrow(DomainException::class);
    expect(fn () => equipmentWith(total: 2, available: -1))->toThrow(DomainException::class);
});

it('requires at least one unit of total', function () {
    expect(fn () => equipmentWith(total: 0))->toThrow(DomainException::class);
});

it('adjusts available by the same difference when changing the total', function () {
    $equipment = equipmentWith(total: 5, available: 2);

    $equipment->changeTotal(8);

    expect($equipment->totalUnits())->toBe(8)
        ->and($equipment->availableUnits())->toBe(5);
});

it('does not leave available negative when reducing the total', function () {
    $equipment = equipmentWith(total: 5, available: 1);

    expect(fn () => $equipment->changeTotal(3))->toThrow(DomainException::class);
});
