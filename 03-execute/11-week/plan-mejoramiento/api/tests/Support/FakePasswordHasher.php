<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\PasswordHasher;

/**
 * Fake hash, reversible only for the test: the "hash" is the password with a prefix. It serves to
 * check that the service hashes on creation and verifies on sign-in, without the cost of Argon2id.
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
