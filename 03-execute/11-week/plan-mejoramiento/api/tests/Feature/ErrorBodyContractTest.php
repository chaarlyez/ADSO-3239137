<?php

declare(strict_types=1);

/**
 * RNF-4 · Every error uses the same body `{ error: { code, message } }` (contract §2). RNF-3 · No
 * response exposes the password or its hash.
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('uses the single error body on 401, 404 and 422', function (): void {
    // 401 without a token.
    $this->getJson('/api/equipment')
        ->assertStatus(401)
        ->assertJsonStructure(['error' => ['code', 'message']]);

    // 404 nonexistent resource.
    $this->getJson('/api/equipment/9999', $this->admin)
        ->assertStatus(404)
        ->assertJsonPath('error.code', 'not_found');

    // 422 business validation (requesting the admin role through the API).
    $this->postJson('/api/users', ['username' => 'x', 'password' => 'secreto123', 'role' => 'admin'], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity')
        ->assertJsonStructure(['error' => ['code', 'message']]);
});

it('never exposes the password or its hash when creating a user', function (): void {
    $response = $this->postJson('/api/users', ['username' => 'nuevo', 'password' => 'secreto123', 'role' => 'assistant'], $this->admin)
        ->assertStatus(201);

    $body = $response->json();
    expect($body)->toHaveKeys(['id', 'username', 'role'])
        ->and($body)->not->toHaveKey('password')
        ->and($body)->not->toHaveKey('password_hash');

    // Not even as text in the raw body.
    expect($response->getContent())->not->toContain('secreto123');
});
