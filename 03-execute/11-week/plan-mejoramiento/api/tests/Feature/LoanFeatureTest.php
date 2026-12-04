<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\LoanLineModel;

/**
 * HU-06 · Register loans end-to-end (CA-06.2…06.6). The business rules with their HTTP status codes,
 * against real PostgreSQL.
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

it('registers a loan with computed status and decrements one unit', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 2);
    $teacherId = ($this->teacher)('D-1');

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)
        ->assertStatus(201)
        ->assertJsonPath('status', 'open')
        ->assertJsonPath('lines.0.categoryName', 'Cámaras')
        ->assertJsonPath('lines.0.equipmentReference', 'CAM-1');

    $this->getJson("/api/equipment/{$equipmentId}", $this->admin)->assertJsonPath('availableUnits', 1);
});

it('rejects repeating the same equipment in a loan (422)', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 5);
    $teacherId = ($this->teacher)('D-1');

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId, $equipmentId]], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});

it('does not leave a teacher with more than two unreturned items (422)', function (): void {
    $teacherId = ($this->teacher)('D-1');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-1', 5)]], $this->admin)->assertStatus(201);
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-2', 5)]], $this->admin)->assertStatus(201);

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-3', 5)]], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity');
});

it('with an equipment item with no units returns 409 and records nothing', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 1);
    $t1 = ($this->teacher)('D-1');
    $t2 = ($this->teacher)('D-2');

    $this->postJson('/api/loans', ['teacherId' => $t1, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);

    $this->postJson('/api/loans', ['teacherId' => $t2, 'equipmentIds' => [$equipmentId]], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    // Only one loan was recorded (the first).
    expect(LoanLineModel::query()->count())->toBe(1);
});

it('does not let a teacher with some overdue item borrow (409)', function (): void {
    $equipmentId = ($this->equipment)('cam-1', 5);
    $teacherId = ($this->teacher)('D-1');
    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [$equipmentId]], $this->admin)->assertStatus(201);

    // Force the due date into the past (simulates the 3 days passing without touching the system clock).
    LoanLineModel::query()->update(['due_at' => now()->subDays(1)]);

    $this->postJson('/api/loans', ['teacherId' => $teacherId, 'equipmentIds' => [($this->equipment)('cam-2', 5)]], $this->admin)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');
});
