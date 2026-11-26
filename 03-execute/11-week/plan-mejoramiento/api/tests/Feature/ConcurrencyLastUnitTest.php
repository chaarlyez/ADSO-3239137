<?php

declare(strict_types=1);

use App\Application\Port\EquipmentRepository;
use App\Infrastructure\Persistence\Eloquent\EquipmentModel;

/**
 * RNF-2 · Concurrencia de la última unidad (ADR-002). El descuento es un UPDATE condicional
 * (`WHERE available_units > 0`): dos intentos sobre la última unidad no pueden ganar los dos. Esta
 * prueba ejerce ese guardado directamente (la garantía real del descuento atómico) y también por HTTP.
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('solo un descuento gana la última unidad; el segundo ve que no quedan', function (): void {
    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 1], $this->admin)->json('id');
    $repo = app(EquipmentRepository::class);

    // Dos "prestadores" compiten por la misma y única unidad.
    expect($repo->decrementAvailable($equipmentId))->toBeTrue();
    expect($repo->decrementAvailable($equipmentId))->toBeFalse();

    expect(EquipmentModel::query()->find($equipmentId)->available_units)->toBe(0);
});

it('por HTTP, el segundo préstamo de la última unidad recibe 409', function (): void {
    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 1], $this->admin)->json('id');
    $t1 = $this->postJson('/api/teachers', ['name' => 'Ana', 'document' => 'D-1'], $this->admin)->json('id');
    $t2 = $this->postJson('/api/teachers', ['name' => 'Beto', 'document' => 'D-2'], $this->admin)->json('id');

    $this->postJson('/api/loans', ['teacherId' => $t1, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);
    $this->postJson('/api/loans', ['teacherId' => $t2, 'equipmentIds' => [$equipmentId]], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});
