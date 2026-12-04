<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\User\User;

/**
 * Persistence port for users (architecture §2). The `admin` is provisioned by the deployment, not
 * by the API (CA-02.3); that is why here only auxiliary users are created and reads serve to sign
 * in. The `username` is unique; the uniqueness is enforced by the database (data-model §9).
 */
interface UserRepository
{
    /** Creates or updates the user and returns it with its id. */
    public function save(User $user): User;

    /** The user with that username (already normalized), or `null`; to sign in (CA-01.1). */
    public function findByUsername(string $username): ?User;

    /** The user with that id, or `null`. */
    public function findById(int $id): ?User;
}
