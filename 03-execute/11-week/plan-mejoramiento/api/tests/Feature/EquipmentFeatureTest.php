<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\EquipmentModel;

/**
 * HU-03, HU-04 · End-to-end catalog (CA-03.1, CA-03.2, CA-03.5, CA-04.1, CA-04.3).
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('creates an equipment item with the reference uppercased and available equal to total', function (): void {
    $this->postJson('/api/equipment', [
        'name' => 'Cámara Sony A7 III',
        'reference' => 'cam-a7-03',
        'categoryId' => 1,
        'totalUnits' => 4,
    ], $this->admin)
        ->assertStatus(201)
        ->assertJsonPath('reference', 'CAM-A7-03')
        ->assertJsonPath('availableUnits', 4)
        ->assertJsonPath('totalUnits', 4);
});

it('rejects a repeated reference among active items with 409', function (): void {
    $payload = ['name' => 'Cámara', 'reference' => 'cam-a7-03', 'categoryId' => 1, 'totalUnits' => 2];
    $this->postJson('/api/equipment', $payload, $this->admin)->assertStatus(201);

    $this->postJson('/api/equipment', $payload, $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});

it('rejects a reference with invalid format with 422', function (): void {
    $this->postJson('/api/equipment', ['name' => 'X', 'reference' => 'a', 'categoryId' => 1, 'totalUnits' => 1], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});

it('searches active equipment paginated and caps the size at 50', function (): void {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/equipment', ['name' => "Equipo $i", 'reference' => "ref-$i", 'categoryId' => 1, 'totalUnits' => 1], $this->admin)->assertStatus(201);
    }

    $this->getJson('/api/equipment?size=999', $this->admin)
        ->assertOk()
        ->assertJsonPath('total', 3)
        ->assertJsonPath('size', 50);
});

it('logically deletes and then the equipment responds 404', function (): void {
    $id = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');

    $this->deleteJson("/api/equipment/{$id}", [], $this->admin)->assertStatus(204);
    $this->getJson("/api/equipment/{$id}", $this->admin)->assertStatus(404);

    // Logical deletion: the record is still in the database, only marked inactive (ADR-003).
    expect(EquipmentModel::query()->withoutGlobalScopes()->find($id))->not->toBeNull();
});

it('does not delete an equipment item with open loans (409)', function (): void {
    $id = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $this->admin)->json('id');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$id]], $this->admin)->assertStatus(201);

    $this->deleteJson("/api/equipment/{$id}", [], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});
