<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\UserRepository;
use App\Domain\User\Role;
use App\Domain\User\User;
use App\Infrastructure\Persistence\Eloquent\UserModel;

/**
 * Eloquent adapter of the {@see UserRepository} port. The `password_hash` is read and written here
 * but stays hidden in the model's serialization (Art. IX, RNF-3). The uniqueness of the `username`
 * is enforced by the database; this adapter does not duplicate it.
 */
final class EloquentUserRepository implements UserRepository
{
    public function save(User $user): User
    {
        $model = $user->id() !== null
            ? UserModel::query()->findOrFail($user->id())
            : new UserModel();

        $model->username = $user->username();
        $model->password_hash = $user->passwordHash();
        $model->role = $user->role()->value;
        $model->save();

        return $this->toDomain($model);
    }

    public function findByUsername(string $username): ?User
    {
        $model = UserModel::query()->where('username', $username)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function findById(int $id): ?User
    {
        $model = UserModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    private function toDomain(UserModel $model): User
    {
        return new User(
            (int) $model->id,
            $model->username,
            $model->password_hash,
            Role::from($model->role),
        );
    }
}
