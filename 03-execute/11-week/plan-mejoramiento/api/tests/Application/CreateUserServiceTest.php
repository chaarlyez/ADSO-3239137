<?php

declare(strict_types=1);

use App\Application\Exception\ConflictException;
use App\Application\Exception\ValidationException;
use App\Application\Service\CreateUserService;
use App\Domain\User\Role;
use Tests\Support\FakePasswordHasher;
use Tests\Support\InMemoryUserRepository;

/**
 * HU-02 · Dar de alta auxiliares (CA-02.2, CA-02.3). La clave nunca se devuelve ni se guarda en
 * claro (RNF-3).
 */
beforeEach(function (): void {
    $this->users = new InMemoryUserRepository();
    $this->hasher = new FakePasswordHasher();
    $this->service = new CreateUserService($this->users, $this->hasher);
});

it('crea un auxiliar con el username en minúsculas y recortado', function (): void {
    $user = $this->service->handle('  Carlos  ', 'clave123', 'assistant');

    expect($user->username())->toBe('carlos')
        ->and($user->role())->toBe(Role::Assistant)
        ->and($user->id())->not->toBeNull();
});

it('nunca guarda ni devuelve la clave en claro', function (): void {
    $user = $this->service->handle('carlos', 'clave123', 'assistant');

    // Lo persistido es el hash, no la clave; el hash no es la clave en claro (RNF-3).
    expect($user->passwordHash())->not->toBe('clave123')
        ->and($this->hasher->verify('clave123', $user->passwordHash()))->toBeTrue();
});

it('rechaza un username repetido con conflicto', function (): void {
    $this->service->handle('carlos', 'clave123', 'assistant');

    expect(fn () => $this->service->handle('CARLOS', 'otra', 'assistant'))
        ->toThrow(ConflictException::class, 'El nombre de usuario ya existe.');
});

it('rechaza pedir el rol admin por la API', function (): void {
    // CA-02.3: el admin lo provisiona el despliegue, nunca la ejecución.
    expect(fn () => $this->service->handle('jefe', 'clave123', 'admin'))
        ->toThrow(ValidationException::class, 'Solo se pueden crear usuarios con rol auxiliar.');
});

it('exige una contraseña no vacía', function (): void {
    expect(fn () => $this->service->handle('carlos', '   ', 'assistant'))
        ->toThrow(ValidationException::class, 'La contraseña es obligatoria.');
});
