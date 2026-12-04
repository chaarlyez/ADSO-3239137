<?php

declare(strict_types=1);

namespace App\Application\Result;

use App\Domain\User\Role;

/**
 * The result of signing in (CA-01.1): the 8-hour token and the role carried inside it. It never
 * carries the password nor its hash (RNF-3).
 */
final readonly class Session
{
    public function __construct(
        public string $token,
        public Role $role,
    ) {
    }
}
