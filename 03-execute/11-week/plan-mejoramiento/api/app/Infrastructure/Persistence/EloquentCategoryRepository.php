<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\CategoryRepository;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryCode;
use App\Infrastructure\Persistence\Eloquent\CategoryModel;

/**
 * Adaptador Eloquent del puerto {@see CategoryRepository}. Traduce el modelo de persistencia a la
 * entidad de dominio {@see Category}: el nombre en español se deriva del `code`, no se lee de la
 * columna, porque la única fuente del nombre es el enum del dominio (RN-4).
 */
final class EloquentCategoryRepository implements CategoryRepository
{
    public function findById(int $id): ?Category
    {
        $model = CategoryModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function all(): array
    {
        return CategoryModel::query()
            ->orderBy('id')
            ->get()
            ->map(fn (CategoryModel $m): Category => $this->toDomain($m))
            ->all();
    }

    private function toDomain(CategoryModel $model): Category
    {
        return new Category((int) $model->id, CategoryCode::from($model->code));
    }
}
