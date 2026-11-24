<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * Una de las cinco categorías sembradas (data-model §2). El nombre en español se deriva del
 * código (única fuente): es el valor que la línea de préstamo congela.
 */
final readonly class Category
{
    public function __construct(
        public int $id,
        public CategoryCode $code,
    ) {
    }

    /** Nombre para el usuario, en español (data-model §2, columna `name`). */
    public function name(): string
    {
        return $this->code->displayName();
    }
}
