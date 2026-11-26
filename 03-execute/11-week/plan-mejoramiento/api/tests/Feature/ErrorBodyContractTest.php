<?php

declare(strict_types=1);

/**
 * RNF-4 · Todo error usa el mismo cuerpo `{ error: { code, message } }` (contrato §2). RNF-3 · Ninguna
 * respuesta expone la contraseña ni su hash.
 */
beforeEach(function (): void {
    $this->admin = authAs('admin', 'jefe');
});

it('usa el cuerpo de error único en 401, 404 y 422', function (): void {
    // 401 sin token.
    $this->getJson('/api/equipment')
        ->assertStatus(401)
        ->assertJsonStructure(['error' => ['code', 'message']]);

    // 404 recurso inexistente.
    $this->getJson('/api/equipment/9999', $this->admin)
        ->assertStatus(404)
        ->assertJsonPath('error.code', 'not_found');

    // 422 validación de negocio (pedir rol admin por la API).
    $this->postJson('/api/users', ['username' => 'x', 'password' => 'secreto123', 'role' => 'admin'], $this->admin)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'unprocessable_entity')
        ->assertJsonStructure(['error' => ['code', 'message']]);
});

it('nunca expone la contraseña ni su hash al crear un usuario', function (): void {
    $response = $this->postJson('/api/users', ['username' => 'nuevo', 'password' => 'secreto123', 'role' => 'assistant'], $this->admin)
        ->assertStatus(201);

    $body = $response->json();
    expect($body)->toHaveKeys(['id', 'username', 'role'])
        ->and($body)->not->toHaveKey('password')
        ->and($body)->not->toHaveKey('password_hash');

    // Ni siquiera como texto en el cuerpo crudo.
    expect($response->getContent())->not->toContain('secreto123');
});
