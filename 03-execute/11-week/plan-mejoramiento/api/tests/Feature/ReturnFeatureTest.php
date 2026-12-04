<?php

declare(strict_types=1);

/**
 * HU-07 · End-to-end return (CA-07.1, CA-07.2, CA-07.4). It adds 1 to the available count, closes
 * the loan when all lines are returned, and returning twice is a conflict.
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

it('returns the line, restores the unit and closes the loan', function (): void {
    $this->postJson("/api/loan-lines/{$this->lineId}/return", [], $this->admin)
        ->assertOk()
        ->assertJsonPath('status', 'returned')
        ->assertJsonPath('returnedAt', fn ($v) => $v !== null);

    $this->getJson("/api/equipment/{$this->equipmentId}", $this->admin)->assertJsonPath('availableUnits', 2);
    $this->getJson("/api/loans/{$this->loanId}", $this->admin)->assertJsonPath('status', 'closed');
});

it('returning twice is 409 and does not add the unit twice', function (): void {
    $this->postJson("/api/loan-lines/{$this->lineId}/return", [], $this->admin)->assertOk();

    $this->postJson("/api/loan-lines/{$this->lineId}/return", [], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    // It stays at the total, never exceeds it (CA-07.3).
    $this->getJson("/api/equipment/{$this->equipmentId}", $this->admin)->assertJsonPath('availableUnits', 2);
});
