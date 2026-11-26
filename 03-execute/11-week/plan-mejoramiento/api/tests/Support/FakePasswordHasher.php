<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\PasswordHasher;

/**
 * Hash de mentira, reversible solo para la prueba: el «hash» es la clave con un prefijo. Sirve para
 * comprobar que el servicio hashea al crear y verifica al iniciar sesión, sin el costo de Argon2id.
 */
final class FakePasswordHasher implements PasswordHasher
{
    private const PREFIX = 'argon2id:';

    public function hash(string $plain): string
    {
        return self::PREFIX . $plain;
    }

    public function verify(string $plain, string $hash): bool
    {
        return hash_equals($hash, self::PREFIX . $plain);
    }
}
