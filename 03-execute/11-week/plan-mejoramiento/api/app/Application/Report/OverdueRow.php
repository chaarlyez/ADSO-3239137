<?php

declare(strict_types=1);

namespace App\Application\Report;

/**
 * A row of the overdue list (HU-09, CA-09.1): an unreturned line whose due date has already passed,
 * with the equipment (frozen), the teacher and the number of days late. The list is ordered by most
 * days late first (CA-09.2); that ordering is set by the query adapter.
 */
final readonly class OverdueRow
{
    public function __construct(
        public int $lineId,
        public int $equipmentId,
        public string $equipmentName,
        public string $equipmentReference,
        public string $teacherName,
        public string $teacherDocument,
        public \DateTimeImmutable $dueAt,
        public int $daysLate,
    ) {
    }
}
