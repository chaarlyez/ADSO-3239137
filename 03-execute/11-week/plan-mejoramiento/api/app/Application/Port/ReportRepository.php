<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;

/**
 * Report query port (architecture §2). These are aggregate reads that read from the **frozen** loan
 * lines (RN-4, Art. VIII): the adapter resolves them with a SQL query using `GROUP BY` and the
 * ordering already applied. The application does not build the aggregate in memory.
 */
interface ReportRepository
{
    /**
     * Most-requested equipment in the range `[from, to]`, one row per equipment and frozen category
     * name, from most to least count (CA-10.1). Range with no loans: empty list (CA-10.2).
     *
     * @return list<MostRequestedRow>
     */
    public function mostRequested(\DateTimeImmutable $from, \DateTimeImmutable $to): array;

    /**
     * Unreturned lines with a due date earlier than `now`, ordered by most days late first
     * (CA-09.1, CA-09.2).
     *
     * @return list<OverdueRow>
     */
    public function overdue(\DateTimeImmutable $now): array;
}
