<?php

declare(strict_types=1);

use App\Application\Exception\ConflictException;
use App\Application\Exception\ValidationException;
use App\Application\Service\CreateUserService;
use App\Domain\User\Role;
use Tests\Support\FakePasswordHasher;
use Tests\Support\InMemoryUserRepository;

/**
 * HU-02 · Register assistants (CA-02.2, CA-02.3). The password is never returned or stored in
 * plaintext (RNF-3).
 */
beforeEach(function (): void {
    $this->users = new InMemoryUserRepository();
    $this->hasher = new FakePasswordHasher();
    $this->service = new CreateUserService($this->users, $this->hasher);
});

it('creates an assistant with the username lowercased and trimmed', function (): void {
    $user = $this->service->handle('  Carlos  ', 'clave123', 'assistant');

    expect($user->username())->toBe('carlos')
        ->and($user->role())->toBe(Role::Assistant)
        ->and($user->id())->not->toBeNull();
});

it('never stores or returns the plaintext password', function (): void {
    $user = $this->service->handle('carlos', 'clave123', 'assistant');

    // What is persisted is the hash, not the password; the hash is not the plaintext password (RNF-3).
    expect($user->passwordHash())->not->toBe('clave123')
        ->and($this->hasher->verify('clave123', $user->passwordHash()))->toBeTrue();
});

it('rejects a repeated username with a conflict', function (): void {
    $this->service->handle('carlos', 'clave123', 'assistant');

    expect(fn () => $this->service->handle('CARLOS', 'otra', 'assistant'))
        ->toThrow(ConflictException::class, 'El nombre de usuario ya existe.');
});

it('rejects requesting the admin role through the API', function (): void {
    // CA-02.3: the admin is provisioned by the deployment, never at runtime.
    expect(fn () => $this->service->handle('jefe', 'clave123', 'admin'))
        ->toThrow(ValidationException::class, 'Solo se pueden crear usuarios con rol auxiliar.');
});

it('requires a non-empty password', function (): void {
    expect(fn () => $this->service->handle('carlos', '   ', 'assistant'))
        ->toThrow(ValidationException::class, 'La contraseña es obligatoria.');
});
