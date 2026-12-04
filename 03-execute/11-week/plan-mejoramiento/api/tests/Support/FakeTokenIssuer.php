<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\TokenIssuer;
use App\Application\Security\TokenClaims;
use App\Domain\User\Role;

/**
 * Fake token issuer: it encodes user and role in a readable string, without a real JWT signature.
 * The 8-hour lifetime (CA-01.1) is checked by the infrastructure test of the real adapter; here it
 * is enough that the service issues a token with the correct role.
 */
final class FakeTokenIssuer implements TokenIssuer
{
    public function issue(int $userId, Role $role): string
    {
        return "tok.{$userId}.{$role->value}";
    }

    public function validate(string $token): ?TokenClaims
    {
        if (!preg_match('/^tok\.(\d+)\.(\w+)$/', $token, $m)) {
            return null;
        }
        $role = Role::tryFrom($m[2]);
        if ($role === null) {
            return null;
        }

        return new TokenClaims((int) $m[1], $role);
    }
}
