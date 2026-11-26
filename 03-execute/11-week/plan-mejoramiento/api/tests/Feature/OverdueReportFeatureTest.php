<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\LoanLineModel;

/**
 * HU-09, HU-10 · Vencidos y reporte de más solicitados de extremo a extremo (CA-09.1, CA-09.2, CA-10.2,
 * CA-10.5).
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('lista los vencidos con sus días de retraso', function (): void {
    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $this->admin)->json('id');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);

    // Vencimiento hace dos días → dos días de retraso.
    LoanLineModel::query()->update(['due_at' => now()->subDays(2)]);

    $this->getJson('/api/overdue', $this->admin)
        ->assertOk()
        ->assertJsonPath('data.0.equipmentName', 'Cámara')
        ->assertJsonPath('data.0.teacherName', 'Laura')
        ->assertJsonPath('data.0.daysLate', 2);
});

it('el reporte de más solicitados es solo para admin (403 al auxiliar)', function (): void {
    $this->getJson('/api/reports/most-requested?from=' . now()->subDay()->toISOString() . '&to=' . now()->addDay()->toISOString(), authAs('assistant', 'ana'))
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');
});

it('rechaza un rango invertido con 422', function (): void {
    $this->getJson('/api/reports/most-requested?from=' . now()->addDay()->toISOString() . '&to=' . now()->subDay()->toISOString(), $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});
