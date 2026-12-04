<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Catalog\Category;

/**
 * Read port for categories (architecture §2). The category catalog is closed: the five are seeded
 * by the migration (data-model §2, §11) and the API neither creates nor deletes them. They are only
 * read, above all to **freeze** the category name onto the loan line (RN-4, Art. VIII).
 */
interface CategoryRepository
{
    /** The category with that id, or `null` if it does not exist. */
    public function findById(int $id): ?Category;

    /**
     * The five seeded categories, to populate forms and filters (HU-03, HU-04).
     *
     * @return list<Category>
     */
    public function all(): array;
}
