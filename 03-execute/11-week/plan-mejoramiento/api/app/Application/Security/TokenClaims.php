<?php

declare(strict_types=1);

namespace App\Application\Security;

use App\Domain\User\Role;

/**
 * What a valid token asserts: who the user is and with which role (CA-01.3). It is a piece of data
 * of the application layer, with nothing from the framework or the token format (JWT lives in
 * infrastructure).
 */
final readonly class TokenClaims
{
    public function __construct(
        public int $userId,
        public Role $role,
    ) {
    }
}
