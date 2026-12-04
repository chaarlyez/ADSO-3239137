<?php

declare(strict_types=1);

namespace App\Application\Report;

/**
 * A row of the most-requested report (HU-10, CA-10.1): an equipment item with its **frozen category
 * name** and the number of times it was loaned within the range. The names come from the loan lines
 * (frozen), not from the live catalog, which is why the report for a closed period does not change
 * even if the equipment or its category is later renamed (CA-10.4, Art. VIII, ADR-004).
 */
final readonly class MostRequestedRow
{
    public function __construct(
        public int $equipmentId,
        public string $equipmentName,
        public string $equipmentReference,
        public string $categoryName,
        public int $times,
    ) {
    }
}
