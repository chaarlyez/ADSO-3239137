<?php

declare(strict_types=1);

/**
 * HU-07 · Devolución de extremo a extremo (CA-07.1, CA-07.2, CA-07.4). Suma 1 a las disponibles, cierra
 * el préstamo cuando todas las líneas se devuelven, y devolver dos veces es conflicto.
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');

    $equipmentId = $this->postJson('/api/equipment', ['name' => 'Cámara', 'reference' => 'cam-1', 'categoryId' => 1, 'totalUnits' => 2], $this->admin)->json('id');
    $teacherId = $this->postJson('/api/teachers', ['name' => 'Laura', 'document' => 'D-1'], $this->admin)->json('id');
    $loan = $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)->json();

    $this->equipmentId = $equipmentId;
    $this->lineId = $loan['lines'][0]['id'];
    $this->loanId = $loan['id'];
});

it('devuelve la línea, repone la unidad y cierra el préstamo', function (): void {
    $this->postJson("/api/loan-lines/{$this->lineId}/return", [], $this->admin)
        ->assertOk()
        ->assertJsonPath('status', 'returned')
        ->assertJsonPath('returnedAt', fn ($v) => $v !== null);

    $this->getJson("/api/equipment/{$this->equipmentId}", $this->admin)->assertJsonPath('availableUnits', 2);
    $this->getJson("/api/loans/{$this->loanId}", $this->admin)->assertJsonPath('status', 'closed');
});

it('devolver dos veces es 409 y no suma la unidad dos veces', function (): void {
    $this->postJson("/api/loan-lines/{$this->lineId}/return", [], $this->admin)->assertOk();

    $this->postJson("/api/loan-lines/{$this->lineId}/return", [], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    // Sigue en el total, nunca lo supera (CA-07.3).
    $this->getJson("/api/equipment/{$this->equipmentId}", $this->admin)->assertJsonPath('availableUnits', 2);
});
