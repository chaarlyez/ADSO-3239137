<?php

declare(strict_types=1);

use App\Application\Port\EquipmentRepository;
use App\Infrastructure\Persistence\Eloquent\EquipmentModel;

/**
 * RNF-2 · Last-unit concurrency (ADR-002). The decrement is a conditional UPDATE
 * (`WHERE available_units > 0`): two attempts on the last unit cannot both win. This test exercises
 * that save directly (the real guarantee of the atomic decrement) and also over HTTP.
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('only one decrement wins the last unit; the second sees none left', function (): void {
    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 1], $this->admin)->json('id');
    $repo = app(EquipmentRepository::class);

    // Two "borrowers" compete for the same and only unit.
    expect($repo->decrementAvailable($equipmentId))->toBeTrue();
    expect($repo->decrementAvailable($equipmentId))->toBeFalse();

    expect(EquipmentModel::query()->find($equipmentId)->available_units)->toBe(0);
});

it('over HTTP, the second loan of the last unit receives 409', function (): void {
    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 1], $this->admin)->json('id');
    $t1 = $this->postJson('/api/teachers', ['name' => 'Ana', 'document' => 'D-1'], $this->admin)->json('id');
    $t2 = $this->postJson('/api/teachers', ['name' => 'Beto', 'document' => 'D-2'], $this->admin)->json('id');

    $this->postJson('/api/loans', ['teacherId' => $t1, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);
    $this->postJson('/api/loans', ['teacherId' => $t2, 'equipmentIds' => [$equipmentId]], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});
