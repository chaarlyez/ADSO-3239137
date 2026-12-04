<?php

declare(strict_types=1);

namespace App\Domain\User;

use App\Domain\Shared\DomainException;

/**
 * System user: administrator or assistant (data-model §3). The `username` is stored in lowercase
 * and trimmed, and is unique (CA-02.2; uniqueness is enforced by the database). The domain never
 * sees the plaintext password: it receives the hash already computed by the `PasswordHasher` port
 * (Art. II, IX); that hash is not exposed (RNF-3).
 */
final class User
{
    private string $username;

    public function __construct(
        private ?int $id,
        string $username,
        private string $passwordHash,
        private Role $role,
    ) {
        $username = strtolower(trim($username));
        if ($username === '') {
            throw new DomainException('El nombre de usuario es obligatorio.');
        }

        $this->username = $username;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function role(): Role
    {
        return $this->role;
    }
}
