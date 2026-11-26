<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\UserRepository;
use App\Domain\User\User;

/**
 * Repositorio de usuarios en memoria. El `username` que guarda la entidad ya viene normalizado
 * (minúsculas y recortado), por eso la búsqueda compara directo. No hay unicidad impuesta aquí: la
 * del nombre la verifica el servicio antes de guardar (CA-02.2), como haría contra la base real.
 */
final class InMemoryUserRepository implements UserRepository
{
    /** @var array<int, User> */
    private array $users = [];
    private int $nextId = 1;

    public function save(User $user): User
    {
        $id = $user->id() ?? $this->nextId++;
        $stored = new User($id, $user->username(), $user->passwordHash(), $user->role());
        $this->users[$id] = $stored;

        return $stored;
    }

    public function findByUsername(string $username): ?User
    {
        foreach ($this->users as $user) {
            if ($user->username() === $username) {
                return $user;
            }
        }

        return null;
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }
}
