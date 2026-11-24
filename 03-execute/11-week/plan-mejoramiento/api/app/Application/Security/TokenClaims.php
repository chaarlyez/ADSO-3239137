<?php

declare(strict_types=1);

namespace App\Application\Security;

use App\Domain\User\Role;

/**
 * Lo que un token válido afirma: quién es el usuario y con qué rol (CA-01.3). Es un dato de la
 * capa de aplicación, sin nada del framework ni del formato del token (JWT vive en infraestructura).
 */
final readonly class TokenClaims
{
    public function __construct(
        public int $userId,
        public Role $role,
    ) {
    }
}
