<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\UserRepository;
use App\Domain\User\User;

/**
 * In-memory user repository. The `username` stored by the entity already comes normalized
 * (lowercase and trimmed), which is why the search compares directly. No uniqueness is enforced
 * here: the username's is checked by the service before saving (CA-02.2), as it would against the
 * real database.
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
