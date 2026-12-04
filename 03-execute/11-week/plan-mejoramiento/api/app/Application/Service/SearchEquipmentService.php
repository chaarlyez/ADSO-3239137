<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\EquipmentRepository;
use App\Application\Query\Paginated;

/**
 * Searches **active** equipment by partial text in name or reference and by category, ordered by
 * name and paginated (HU-04, CA-04.1, CA-04.2). The page size is capped at 50 (RNF, contract) and
 * the minimum page is 1; the response includes the total number of matches.
 */
final readonly class SearchEquipmentService
{
    private const MAX_SIZE = 50;

    public function __construct(private EquipmentRepository $equipment)
    {
    }

    public function handle(?string $text, ?int $categoryId, int $page, int $size): Paginated
    {
        $page = max(1, $page);
        $size = max(1, min(self::MAX_SIZE, $size));

        return $this->equipment->search($text, $categoryId, $page, $size);
    }
}
