<?php

declare(strict_types=1);

/**
 * HU-01 · Autenticación y autorización de extremo a extremo (CA-01.2, CA-01.3). Recorre el middleware
 * real contra PostgreSQL.
 */
it('expone /health y /auth/login sin token', function (): void {
    $this->getJson('/api/health')->assertOk()->assertJson(['status' => 'ok']);

    provisionUser('assistant', 'ana');
    $this->postJson('/api/auth/login', ['username' => 'ana', 'password' => 'secreto123'])
        ->assertOk()
        ->assertJsonPath('role', 'assistant')
        ->assertJsonStructure(['token', 'role', 'expiresAt']);
});

it('responde 401 sin token en una ruta protegida', function (): void {
    $this->getJson('/api/equipment')->assertStatus(401)->assertJsonPath('error.code', 'unauthorized');
});

it('responde 403 cuando el rol no alcanza', function (): void {
    // Un auxiliar no puede crear usuarios (es solo admin, HU-02).
    $this->postJson('/api/users', ['username' => 'x', 'password' => 'y', 'role' => 'assistant'], authAs('assistant'))
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');
});

it('responde 401 con credenciales inválidas sin revelar cuál falló', function (): void {
    provisionUser('assistant', 'ana');

    $this->postJson('/api/auth/login', ['username' => 'ana', 'password' => 'mala'])
        ->assertStatus(401)
        ->assertJsonPath('error.message', 'Usuario o contraseña inválidos.');

    $this->postJson('/api/auth/login', ['username' => 'nadie', 'password' => 'secreto123'])
        ->assertStatus(401)
        ->assertJsonPath('error.message', 'Usuario o contraseña inválidos.');
});
