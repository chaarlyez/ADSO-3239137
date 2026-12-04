<?php

declare(strict_types=1);

/**
 * HU-01 · End-to-end authentication and authorization (CA-01.2, CA-01.3). It walks the real
 * middleware against PostgreSQL.
 */
it('exposes /health and /auth/login without a token', function (): void {
    $this->getJson('/api/health')->assertOk()->assertJson(['status' => 'ok']);

    provisionUser('assistant', 'ana');
    $this->postJson('/api/auth/login', ['username' => 'ana', 'password' => 'secreto123'])
        ->assertOk()
        ->assertJsonPath('role', 'assistant')
        ->assertJsonStructure(['token', 'role', 'expiresAt']);
});

it('responds 401 without a token on a protected route', function (): void {
    $this->getJson('/api/equipment')->assertStatus(401)->assertJsonPath('error.code', 'unauthorized');
});

it('responds 403 when the role is not enough', function (): void {
    // An assistant cannot create users (that is admin only, HU-02).
    $this->postJson('/api/users', ['username' => 'x', 'password' => 'y', 'role' => 'assistant'], authAs('assistant'))
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');
});

it('responds 401 with invalid credentials without revealing which one failed', function (): void {
    provisionUser('assistant', 'ana');

    $this->postJson('/api/auth/login', ['username' => 'ana', 'password' => 'mala'])
        ->assertStatus(401)
        ->assertJsonPath('error.message', 'Usuario o contraseña inválidos.');

    $this->postJson('/api/auth/login', ['username' => 'nadie', 'password' => 'secreto123'])
        ->assertStatus(401)
        ->assertJsonPath('error.message', 'Usuario o contraseña inválidos.');
});
