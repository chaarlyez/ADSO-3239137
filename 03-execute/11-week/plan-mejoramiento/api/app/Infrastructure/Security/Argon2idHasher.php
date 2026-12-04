<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Port\PasswordHasher;

/**
 * Adapter of the {@see PasswordHasher} port with PHP's own Argon2id (plan §1). The plaintext
 * password is never stored or logged (Art. IX, RNF-3): it is only turned into a hash or verified.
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
