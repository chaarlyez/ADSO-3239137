<?php

declare(strict_types=1);

use App\Application\Port\PasswordHasher;
use App\Application\Port\TokenIssuer;
use App\Application\Port\UserRepository;
use App\Domain\User\Role;
use App\Domain\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * Pest configuration. Only the tests that touch the framework use Laravel's TestCase.
 * The domain ones (tests/Unit) and the application ones (tests/Application) are deliberately left
 * out: they are plain PHP with in-memory doubles of the ports, without a database or server
 * (constitution, Art. I; plan §3), and run with PHPUnit's TestCase. The use cases are tested against
 * the same ports that the real adapter later implements, without changing their expectations
 * (Art. IV, LSP).
 *
 * The Feature tests walk the full HTTP route against real PostgreSQL; `RefreshDatabase` leaves the
 * schema (and the category seed) clean on each test.
 */

uses(Tests\TestCase::class)->in('Feature', 'Architecture');
uses(RefreshDatabase::class)->in('Feature');

/**
 * Creates a user (admin or assistant) through the real repository —as the deployment would for the
 * admin— and returns its id. It does not go through the API: the admin is not created through the
 * API (CA-02.3).
 */
function provisionUser(string $role, string $username = 'user', string $password = 'secreto123'): int
{
    $users = app(UserRepository::class);
    $hasher = app(PasswordHasher::class);
    $user = $users->save(new User(null, $username, $hasher->hash($password), Role::from($role)));

    return (int) $user->id();
}

/** Issues a valid token for that user and role, with the same JWT issuer that the middleware validates. */
function tokenFor(int $userId, string $role): string
{
    return app(TokenIssuer::class)->issue($userId, Role::from($role));
}

/**
 * Provisions a user of the given role and returns the `Authorization` header ready for the request.
 *
 * @return array<string, string>
 */
function authAs(string $role, string $username = 'user'): array
{
    $id = provisionUser($role, $username);

    return ['Authorization' => 'Bearer ' . tokenFor($id, $role)];
}
