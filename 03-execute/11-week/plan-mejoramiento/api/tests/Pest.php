<?php

declare(strict_types=1);

use App\Application\Port\PasswordHasher;
use App\Application\Port\TokenIssuer;
use App\Application\Port\UserRepository;
use App\Domain\User\Role;
use App\Domain\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * Configuración de Pest. Solo las pruebas que tocan el framework usan el TestCase de Laravel.
 * Las de dominio (tests/Unit) y las de aplicación (tests/Application) quedan fuera a propósito: son
 * PHP puro con dobles en memoria de los puertos, sin base ni servidor (constitución, Art. I;
 * plan §3), y corren con el TestCase de PHPUnit. Los casos de uso se prueban contra los mismos
 * puertos que después implementa el adaptador real, sin cambiar sus expectativas (Art. IV, LSP).
 *
 * Las pruebas de Feature recorren la ruta HTTP completa contra PostgreSQL real; `RefreshDatabase`
 * deja el esquema (y la semilla de categorías) limpio en cada prueba.
 */

uses(Tests\TestCase::class)->in('Feature', 'Architecture');
uses(RefreshDatabase::class)->in('Feature');

/**
 * Crea un usuario (admin o auxiliar) por el repositorio real —como haría el despliegue para el
 * admin— y devuelve su id. No pasa por la API: el admin no se crea por la API (CA-02.3).
 */
function provisionUser(string $role, string $username = 'user', string $password = 'secreto123'): int
{
    $users = app(UserRepository::class);
    $hasher = app(PasswordHasher::class);
    $user = $users->save(new User(null, $username, $hasher->hash($password), Role::from($role)));

    return (int) $user->id();
}

/** Emite un token válido para ese usuario y rol, con el mismo emisor JWT que valida el middleware. */
function tokenFor(int $userId, string $role): string
{
    return app(TokenIssuer::class)->issue($userId, Role::from($role));
}

/**
 * Provisiona un usuario del rol dado y devuelve la cabecera `Authorization` lista para la petición.
 *
 * @return array<string, string>
 */
function authAs(string $role, string $username = 'user'): array
{
    $id = provisionUser($role, $username);

    return ['Authorization' => 'Bearer ' . tokenFor($id, $role)];
}
