<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Port\PasswordHasher;

/**
 * Adaptador del puerto {@see PasswordHasher} con Argon2id del propio PHP (plan §1). La clave en claro
 * nunca se guarda ni se registra (Art. IX, RNF-3): solo se transforma en hash o se verifica.
 */
final class Argon2idHasher implements PasswordHasher
{
    public function hash(string $plain): string
    {
        return password_hash($plain, PASSWORD_ARGON2ID);
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }
}
