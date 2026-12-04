<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\CategoryRepository;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryCode;
use App\Infrastructure\Persistence\Eloquent\CategoryModel;

/**
 * Eloquent adapter of the {@see CategoryRepository} port. It translates the persistence model to the
 * {@see Category} domain entity: the Spanish name is derived from the `code`, not read from the
 * column, because the single source of the name is the domain enum (RN-4).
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
