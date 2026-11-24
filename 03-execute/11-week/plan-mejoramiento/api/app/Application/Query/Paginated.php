<?php

declare(strict_types=1);

namespace App\Application\Query;

/**
 * Una página de resultados y el total de coincidencias (CA-04.2, CA-08.2). Lo devuelven las
 * búsquedas paginadas de los repositorios; el total permite al cliente saber cuántas páginas hay.
 *
 * @template T
 */
final readonly class Paginated
{
    /**
     * @param list<T> $items elementos de esta página
     * @param int $total total de coincidencias (todas las páginas)
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $size,
    ) {
    }
}
