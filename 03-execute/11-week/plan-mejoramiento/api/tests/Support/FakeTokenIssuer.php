<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\TokenIssuer;
use App\Application\Security\TokenClaims;
use App\Domain\User\Role;

/**
 * Emisor de token de mentira: codifica usuario y rol en una cadena legible, sin firma JWT real. La
 * vigencia de 8 horas (CA-01.1) la verifica la prueba de infraestructura del adaptador real; aquí
 * basta con que el servicio emita un token con el rol correcto.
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
