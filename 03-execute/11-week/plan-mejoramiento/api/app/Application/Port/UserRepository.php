<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\User\User;

/**
 * Puerto de persistencia de usuarios (architecture §2). El `admin` lo provisiona el despliegue,
 * no la API (CA-02.3); por eso aquí solo se crean auxiliares y se lee para iniciar sesión. El
 * `username` es único; la unicidad la impone la base (data-model §9).
 */
interface UserRepository
{
    /** Crea o actualiza el usuario y lo devuelve con su id. */
    public function save(User $user): User;

    /** El usuario con ese nombre (ya normalizado), o `null`; para iniciar sesión (CA-01.1). */
    public function findByUsername(string $username): ?User;

    /** El usuario con ese id, o `null`. */
    public function findById(int $id): ?User;
}
