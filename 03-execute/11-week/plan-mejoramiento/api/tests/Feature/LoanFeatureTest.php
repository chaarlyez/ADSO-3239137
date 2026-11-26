<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\LoanLineModel;

/**
 * HU-06 · Registrar préstamos de extremo a extremo (CA-06.2…06.6). Las reglas de negocio con sus
 * códigos HTTP, contra PostgreSQL real.
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');

    $this->equipment = function (string $reference, int $total): int {
        return $this->postJson('/api/equipment', [
            'name' => 'Equipo ' . $reference,
            'reference' => $reference,
            'categoryId' => 1,
            'totalUnits' => $total,
        ], $this->admin)->json('id');
    };
    $this->teacher = function (string $document): int {
        return $this->postJson('/api/teachers', ['name' => 'Docente ' . $document, 'document' => $document], $this->admin)->json('id');
    };
});

it('registra un préstamo con estado calculado y descuenta una unidad', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 2);
    $teacherId = ($this->teacher)('D-1');

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)
        ->assertStatus(201)
        ->assertJsonPath('status', 'open')
        ->assertJsonPath('lines.0.categoryName', 'Cámaras')
        ->assertJsonPath('lines.0.equipmentReference', 'CAM-1');

    $this->getJson("/api/equipment/{$equipmentId}", $this->admin)->assertJsonPath('availableUnits', 1);
});

it('rechaza repetir el mismo equipo en un préstamo (422)', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 5);
    $teacherId = ($this->teacher)('D-1');

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId, $equipmentId]], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});

it('no deja a un docente con más de dos equipos sin devolver (422)', function (): void {
    $teacherId = ($this->teacher)('D-1');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-1', 5)]], $this->admin)->assertStatus(201);
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-2', 5)]], $this->admin)->assertStatus(201);

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-3', 5)]], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});

it('con un equipo sin unidades devuelve 409 y no registra nada', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 1);
    $t1 = ($this->teacher)('D-1');
    $t2 = ($this->teacher)('D-2');

    $this->postJson('/api/loans', ['teacherId' => $t1, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);

    $this->postJson('/api/loans', ['teacherId' => $t2, 'equipmentIds' => [$equipmentId]], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    // Solo quedó un préstamo registrado (el primero).
    expect(LoanLineModel::query()->count())->toBe(1);
});

it('no deja pedir a un docente con algún equipo vencido (409)', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 5);
    $teacherId = ($this->teacher)('D-1');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);

    // Fuerza el vencimiento al pasado (simula el paso de los 3 días sin tocar el reloj del sistema).
    LoanLineModel::query()->update(['due_at' => now()->subDays(1)]);

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-2', 5)]], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});
