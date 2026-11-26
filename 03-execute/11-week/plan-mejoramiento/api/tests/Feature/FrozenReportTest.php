<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\EquipmentModel;

/**
 * Art. VIII / CA-10.4 (ADR-004) · El reporte lee de los valores **congelados** en la línea, no del
 * catálogo vivo: renombrar el equipo después de prestarlo no cambia un reporte de un periodo ya cerrado.
 */
it('mantiene el nombre congelado en el reporte aunque se renombre el equipo', function (): void {
    $admin = authAs('admin', 'jefe');

    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara Original', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 3], $admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $admin)->json('id');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $admin)->assertStatus(201);

    // Renombrar el equipo en el catálogo vivo DESPUÉS del préstamo.
    EquipmentModel::query()->where('id', $equipmentId)->update(['name' => 'Cámara Renombrada']);

    $report = $this->getJson('/api/reports/most-requested?from=' . now()->subDay()->toISOString() . '&to=' . now()->addDay()->toISOString(), $admin)
        ->assertOk()
        ->json();

    // El reporte sigue mostrando el nombre que tenía al prestarse, no el nuevo.
    expect($report['data'][0]['equipmentName'])->toBe('Cámara Original')
        ->and($report['data'][0]['times'])->toBe(1);
});
