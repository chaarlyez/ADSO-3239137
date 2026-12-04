<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Exception\ValidationException;
use App\Application\Port\PasswordHasher;
use App\Application\Port\UserRepository;
use App\Domain\User\Role;
use App\Domain\User\User;

/**
 * Registers an assistant (HU-02, admin only). Requesting the `admin` role through the API is
 * rejected (CA-02.3): the admin is provisioned by the deployment, never at runtime. The `username`
 * is normalized and must be unique (CA-02.2). The plaintext password only passes on its way to the
 * hash: it is never stored or returned (RNF-3, Art. IX).
 */
final readonly class CreateUserService
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $hasher,
    ) {
    }

    public function handle(string $username, string $password, string $requestedRole): User
    {
        if ($requestedRole !== Role::Assistant->value) {
            throw new ValidationException('Solo se pueden crear usuarios con rol auxiliar.');
        }
        if (trim($password) === '') {
            throw new ValidationException('La contraseña es obligatoria.');
        }

        $normalized = strtolower(trim($username));
        if ($this->users->findByUsername($normalized) !== null) {
            throw new ConflictException('El nombre de usuario ya existe.');
        }

        $user = new User(null, $username, $this->hasher->hash($password), Role::Assistant);

        return $this->users->save($user);
    }
}
