<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\CategoryRepository;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryCode;

/**
 * The five seeded categories (data-model §2, §11), with stable ids 1..5 in enum order. Closed
 * catalog: they are neither created nor deleted.
 */
final class InMemoryCategoryRepository implements CategoryRepository
{
    /** @var array<int, Category> */
    private array $categories;

    public function __construct()
    {
        $id = 1;
        foreach (CategoryCode::cases() as $code) {
            $this->categories[$id] = new Category($id, $code);
            $id++;
        }
    }

    public function findById(int $id): ?Category
    {
        return $this->categories[$id] ?? null;
    }

    public function all(): array
    {
        return array_values($this->categories);
    }
}
