<?php

declare(strict_types=1);

namespace App\Application\Query;

/**
 * A page of results plus the total number of matches (CA-04.2, CA-08.2). Returned by the paginated
 * searches of the repositories; the total lets the client know how many pages there are.
 *
 * @template T
 */
final readonly class Paginated
{
    /**
     * @param list<T> $items items on this page
     * @param int $total total matches (across all pages)
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $size,
    ) {
    }
}
