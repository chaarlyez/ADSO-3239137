<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\LoanLineModel;

/**
 * HU-09, HU-10 · Overdue items and most-requested report end-to-end (CA-09.1, CA-09.2, CA-10.2,
 * CA-10.5).
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('lists the overdue items with their days late', function (): void {
    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $this->admin)->json('id');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);

    // Due date two days ago → two days late.
    LoanLineModel::query()->update(['due_at' => now()->subDays(2)]);

    $this->getJson('/api/overdue', $this->admin)
        ->assertOk()
        ->assertJsonPath('data.0.equipmentName', 'Cámara')
        ->assertJsonPath('data.0.teacherName', 'Laura')
        ->assertJsonPath('data.0.daysLate', 2);
});

it('the most-requested report is admin only (403 for the assistant)', function (): void {
    $this->getJson('/api/reports/most-requested?from=' . now()->subDay()->toISOString() . '&to=' . now()->addDay()->toISOString(), authAs('assistant', 'ana'))
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');
});

it('rejects an inverted range with 422', function (): void {
    $this->getJson('/api/reports/most-requested?from=' . now()->addDay()->toISOString() . '&to=' . now()->subDay()->toISOString(), $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});
