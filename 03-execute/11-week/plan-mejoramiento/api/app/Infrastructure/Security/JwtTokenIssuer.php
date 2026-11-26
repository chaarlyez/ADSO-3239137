<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Port\TokenIssuer;
use App\Application\Security\TokenClaims;
use App\Domain\User\Role;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Adaptador del puerto {@see TokenIssuer} con JWT (firebase/php-jwt). El rol viaja DENTRO del token
 * firmado (architecture §7), con vigencia de 8 horas (CA-01.1). La clave de firma viene del entorno
 * (Art. IX). Un token manipulado, expirado o con rol desconocido no valida: devuelve `null` (CA-01.3).
 */
final class JwtTokenIssuer implements TokenIssuer
{
    public function __construct(
        private readonly string $secret,
        private readonly int $ttl,
        private readonly string $algo = 'HS256',
    ) {
    }

    public function issue(int $userId, Role $role): string
    {
        $now = time();

        return JWT::encode([
            'sub' => $userId,
            'role' => $role->value,
            'iat' => $now,
            'exp' => $now + $this->ttl,
        ], $this->secret, $this->algo);
    }

    public function validate(string $token): ?TokenClaims
    {
        try {
            $payload = JWT::decode($token, new Key($this->secret, $this->algo));
        } catch (\Throwable) {
            return null;
        }

        $role = Role::tryFrom((string) ($payload->role ?? ''));
        if ($role === null || !isset($payload->sub)) {
            return null;
        }

        return new TokenClaims((int) $payload->sub, $role);
    }
}
