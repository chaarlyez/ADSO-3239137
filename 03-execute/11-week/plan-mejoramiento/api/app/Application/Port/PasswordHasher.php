<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Password hashing port (architecture §2). The application sees plaintext passwords only in
 * passing: it turns them into a hash with this port and never stores or logs them (Art. IX, RNF-3).
 * The real adapter uses Argon2id (plan §1).
 */
interface PasswordHasher
{
    /** Returns the hash of a plaintext password. */
    public function hash(string $plain): string;

    /** Checks a plaintext password against its hash, without revealing why it fails (CA-01.2). */
    public function verify(string $plain, string $hash): bool;
}
