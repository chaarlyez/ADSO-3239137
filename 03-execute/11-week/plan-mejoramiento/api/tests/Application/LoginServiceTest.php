<?php

declare(strict_types=1);

use App\Application\Exception\UnauthorizedException;
use App\Application\Service\LoginService;
use App\Domain\User\Role;
use App\Domain\User\User;
use Tests\Support\FakePasswordHasher;
use Tests\Support\FakeTokenIssuer;
use Tests\Support\InMemoryUserRepository;

/**
 * HU-01 · Sign in (CA-01.1, CA-01.2). Use case with in-memory doubles of the ports.
 */
beforeEach(function (): void {
    $this->users = new InMemoryUserRepository();
    $this->hasher = new FakePasswordHasher();
    $this->service = new LoginService($this->users, $this->hasher, new FakeTokenIssuer());

    $this->users->save(new User(null, 'ana', $this->hasher->hash('secreta'), Role::Assistant));
});

it('issues a token with the role for valid credentials', function (): void {
    $session = $this->service->handle('ana', 'secreta');

    expect($session->role)->toBe(Role::Assistant)
        ->and($session->token)->toBe('tok.1.assistant');
});

it('normalizes the username before looking it up', function (): void {
    // The username is stored lowercased and trimmed; signing in with another case still works.
    $session = $this->service->handle('  ANA  ', 'secreta');

    expect($session->role)->toBe(Role::Assistant);
});

it('rejects a wrong password without revealing which one failed', function (): void {
    expect(fn () => $this->service->handle('ana', 'otra'))
        ->toThrow(UnauthorizedException::class, 'Usuario o contraseña inválidos.');
});

it('gives the same message when the user does not exist', function (): void {
    // CA-01.2: "does not exist" and "wrong password" answer identically, so as not to leak which users exist.
    expect(fn () => $this->service->handle('fantasma', 'secreta'))
        ->toThrow(UnauthorizedException::class, 'Usuario o contraseña inválidos.');
});
