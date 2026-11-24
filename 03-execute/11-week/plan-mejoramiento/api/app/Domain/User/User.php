<?php

declare(strict_types=1);

namespace App\Domain\User;

use App\Domain\Shared\DomainException;

/**
 * Usuario del sistema: administrador o auxiliar (data-model §3). El `username` se guarda en
 * minúsculas y recortado, y es único (CA-02.2; la unicidad la impone la base). El dominio nunca
 * ve la clave en claro: recibe el hash ya calculado por el puerto `PasswordHasher` (Art. II, IX);
 * ese hash no se expone (RNF-3).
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
