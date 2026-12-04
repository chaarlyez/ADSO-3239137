<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * One of the five seeded categories (data-model §2). The Spanish name is derived from the code
 * (single source): it is the value that the loan line freezes.
 */
final readonly class Category
{
    public function __construct(
        public int $id,
        public CategoryCode $code,
    ) {
    }

    /** User-facing name, in Spanish (data-model §2, `name` column). */
    public function name(): string
    {
        return $this->code->displayName();
    }
}
