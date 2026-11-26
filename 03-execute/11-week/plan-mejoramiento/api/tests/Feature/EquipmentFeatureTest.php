<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\EquipmentModel;

/**
 * HU-03, HU-04 · Catálogo de extremo a extremo (CA-03.1, CA-03.2, CA-03.5, CA-04.1, CA-04.3).
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('crea un equipo con la referencia en mayúsculas y las disponibles iguales al total', function (): void {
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

it('rechaza una referencia repetida entre activos con 409', function (): void {
    $payload = ['name' => 'Cámara', 'reference' => 'cam-a7-03', 'categoryId' => 1, 'totalUnits' => 2];
    $this->postJson('/api/equipment', $payload, $this->admin)->assertStatus(201);

    $this->postJson('/api/equipment', $payload, $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});

it('rechaza una referencia con formato inválido con 422', function (): void {
    $this->postJson('/api/equipment', ['name' => 'X', 'reference' => 'a', 'categoryId' => 1, 'totalUnits' => 1], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});

it('busca equipos activos paginados y acota el tamaño a 50', function (): void {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/equipment', ['name' => "Equipo $i", 'reference' => "ref-$i", 'categoryId' => 1, 'totalUnits' => 1], $this->admin)->assertStatus(201);
    }

    $this->getJson('/api/equipment?size=999', $this->admin)
        ->assertOk()
        ->assertJsonPath('total', 3)
        ->assertJsonPath('size', 50);
});

it('da de baja lógica y luego el equipo responde 404', function (): void {
    $id = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');

    $this->deleteJson("/api/equipment/{$id}", [], $this->admin)->assertStatus(204);
    $this->getJson("/api/equipment/{$id}", $this->admin)->assertStatus(404);

    // Baja lógica: el registro sigue en la base, solo marcado inactivo (ADR-003).
    expect(EquipmentModel::query()->withoutGlobalScopes()->find($id))->not->toBeNull();
});

it('no da de baja un equipo con préstamos abiertos (409)', function (): void {
    $id = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $this->admin)->json('id');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$id]], $this->admin)->assertStatus(201);

    $this->deleteJson("/api/equipment/{$id}", [], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});
