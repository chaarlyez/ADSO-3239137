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
 * HU-01 · Iniciar sesión (CA-01.1, CA-01.2). Caso de uso con dobles en memoria de los puertos.
 */
beforeEach(function (): void {
    $this->users = new InMemoryUserRepository();
    $this->hasher = new FakePasswordHasher();
    $this->service = new LoginService($this->users, $this->hasher, new FakeTokenIssuer());

    $this->users->save(new User(null, 'ana', $this->hasher->hash('secreta'), Role::Assistant));
});

it('emite un token con el rol para credenciales válidas', function (): void {
    $session = $this->service->handle('ana', 'secreta');

    expect($session->role)->toBe(Role::Assistant)
        ->and($session->token)->toBe('tok.1.assistant');
});

it('normaliza el usuario antes de buscarlo', function (): void {
    // El username se guarda en minúsculas y recortado; iniciar sesión con otra caja igual funciona.
    $session = $this->service->handle('  ANA  ', 'secreta');

    expect($session->role)->toBe(Role::Assistant);
});

it('rechaza una clave incorrecta sin revelar cuál falló', function (): void {
    expect(fn () => $this->service->handle('ana', 'otra'))
        ->toThrow(UnauthorizedException::class, 'Usuario o contraseña inválidos.');
});

it('da el mismo mensaje cuando el usuario no existe', function (): void {
    // CA-01.2: «no existe» y «clave mala» responden idéntico, para no filtrar qué usuarios hay.
    expect(fn () => $this->service->handle('fantasma', 'secreta'))
        ->toThrow(UnauthorizedException::class, 'Usuario o contraseña inválidos.');
});
