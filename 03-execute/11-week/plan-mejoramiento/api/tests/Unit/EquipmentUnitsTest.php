<?php

declare(strict_types=1);

use App\Domain\Catalog\Equipment;
use App\Domain\Catalog\Reference;
use App\Domain\Shared\DomainException;

/**
 * Prueba 1 del plan §3. El descuento y la devolución de unidades respetan 0 ≤ disponibles ≤ total
 * (RN-1, V-1). La misma invariante vive en el `CHECK` de la base (Art. VI).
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

it('arranca con las disponibles iguales al total al dar de alta', function () {
    $equipment = Equipment::create('Cámara Sony A7', Reference::fromInput('CAM-001'), 1, 4);

    expect($equipment->totalUnits())->toBe(4)
        ->and($equipment->availableUnits())->toBe(4);
});

it('descuenta una unidad al prestar', function () {
    $equipment = equipmentWith(total: 3);

    $equipment->dispatchOne();

    expect($equipment->availableUnits())->toBe(2);
});

it('no presta cuando no hay unidades disponibles', function () {
    $equipment = equipmentWith(total: 2, available: 0);

    expect(fn () => $equipment->dispatchOne())->toThrow(DomainException::class);
});

it('suma una unidad al devolver', function () {
    $equipment = equipmentWith(total: 3, available: 1);

    $equipment->returnOne();

    expect($equipment->availableUnits())->toBe(2);
});

it('nunca deja las disponibles por encima del total al devolver', function () {
    $equipment = equipmentWith(total: 2, available: 2);

    expect(fn () => $equipment->returnOne())->toThrow(DomainException::class);
});

it('rechaza construir con disponibles fuera de rango', function () {
    expect(fn () => equipmentWith(total: 2, available: 3))->toThrow(DomainException::class);
    expect(fn () => equipmentWith(total: 2, available: -1))->toThrow(DomainException::class);
});

it('exige al menos una unidad de total', function () {
    expect(fn () => equipmentWith(total: 0))->toThrow(DomainException::class);
});

it('ajusta las disponibles en la misma diferencia al cambiar el total', function () {
    $equipment = equipmentWith(total: 5, available: 2);

    $equipment->changeTotal(8);

    expect($equipment->totalUnits())->toBe(8)
        ->and($equipment->availableUnits())->toBe(5);
});

it('no deja disponibles negativas al reducir el total', function () {
    $equipment = equipmentWith(total: 5, available: 1);

    expect(fn () => $equipment->changeTotal(3))->toThrow(DomainException::class);
});
