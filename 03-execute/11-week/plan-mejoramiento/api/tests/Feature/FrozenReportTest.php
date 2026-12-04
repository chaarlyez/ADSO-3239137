<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\EquipmentModel;

/**
 * Art. VIII / CA-10.4 (ADR-004) · The report reads from the **frozen** values on the line, not from
 * the live catalog: renaming the equipment after lending it does not change a report of an
 * already-closed period.
 */
it('keeps the frozen name in the report even if the equipment is renamed', function (): void {
    $admin = authAs('admin', 'jefe');

    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara Original', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 3], $admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $admin)->json('id');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $admin)->assertStatus(201);

    // Rename the equipment in the live catalog AFTER the loan.
    EquipmentModel::query()->where('id', $equipmentId)->update(['name' => 'Cámara Renombrada']);

    $report = $this->getJson('/api/reports/most-requested?from=' . now()->subDay()->toISOString() . '&to=' . now()->addDay()->toISOString(), $admin)
        ->assertOk()
        ->json();

    // The report still shows the name it had when lent, not the new one.
    expect($report['data'][0]['equipmentName'])->toBe('Cámara Original')
        ->and($report['data'][0]['times'])->toBe(1);
});
