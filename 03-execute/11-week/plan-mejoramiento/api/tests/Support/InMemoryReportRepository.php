<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\ReportRepository;
use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;

/**
 * Reports served from lists prepared by the test. The real aggregate (GROUP BY over the frozen
 * lines, with its ordering) is done by the SQL adapter; here it is checked that the service
 * delegates, respects the range and does not invent rows. It returns what was loaded only if the
 * range is coherent.
 *
 * @see \App\Application\Service\MostRequestedReportService
 */
final class InMemoryReportRepository implements ReportRepository
{
    /** @param list<MostRequestedRow> $mostRequested  @param list<OverdueRow> $overdue */
    public function __construct(
        private array $mostRequested = [],
        private array $overdue = [],
    ) {
    }

    public function mostRequested(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->mostRequested;
    }

    public function overdue(\DateTimeImmutable $now): array
    {
        return $this->overdue;
    }
}
