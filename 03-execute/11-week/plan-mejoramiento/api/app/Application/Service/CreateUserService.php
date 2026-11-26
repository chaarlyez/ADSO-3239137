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
 * Da de alta un auxiliar (HU-02, solo admin). Pedir el rol `admin` por la API se rechaza (CA-02.3):
 * el admin lo provisiona el despliegue, nunca la ejecución. El `username` se normaliza y debe ser
 * único (CA-02.2). La clave en claro solo pasa de camino al hash: nunca se guarda ni se devuelve
 * (RNF-3, Art. IX).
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
