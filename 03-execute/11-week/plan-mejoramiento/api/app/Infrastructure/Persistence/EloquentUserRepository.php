<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\UserRepository;
use App\Domain\User\Role;
use App\Domain\User\User;
use App\Infrastructure\Persistence\Eloquent\UserModel;

/**
 * Adaptador Eloquent del puerto {@see UserRepository}. El `password_hash` se lee y escribe aquí pero
 * queda oculto en la serialización del modelo (Art. IX, RNF-3). La unicidad del `username` la impone
 * la base; este adaptador no la duplica.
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
