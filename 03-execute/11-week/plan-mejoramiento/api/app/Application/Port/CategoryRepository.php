<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Catalog\Category;

/**
 * Puerto de lectura de categorías (architecture §2). El catálogo de categorías es cerrado: las
 * cinco las siembra la migración (data-model §2, §11) y la API no las crea ni borra. Solo se leen,
 * sobre todo para **congelar** el nombre de la categoría en la línea de préstamo (RN-4, Art. VIII).
 */
interface CategoryRepository
{
    /** La categoría con ese id, o `null` si no existe. */
    public function findById(int $id): ?Category;

    /**
     * Las cinco categorías sembradas, para poblar formularios y filtros (HU-03, HU-04).
     *
     * @return list<Category>
     */
    public function all(): array;
}
