<?php

declare(strict_types=1);

namespace App\Application\Result;

use App\Domain\User\Role;

/**
 * El resultado de iniciar sesión (CA-01.1): el token de 8 horas y el rol que viaja dentro de él.
 * Nunca lleva la contraseña ni su hash (RNF-3).
 */
final readonly class Session
{
    public function __construct(
        public string $token,
        public Role $role,
    ) {
    }
}
