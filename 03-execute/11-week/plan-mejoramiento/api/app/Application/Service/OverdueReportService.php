<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\Clock;
use App\Application\Port\ReportRepository;

/**
 * Lists the overdue equipment (HU-09): unreturned lines whose due date has already passed relative
 * to the current instant, with equipment, teacher and days late, ordered by most days late first
 * (CA-09.1, CA-09.2). "Now" comes from the domain clock (RN-6, UTC).
 */
final readonly class OverdueReportService
{
    public function __construct(
        private ReportRepository $reports,
        private Clock $clock,
    ) {
    }

    /**
     * @return list<\App\Application\Report\OverdueRow>
     */
    public function handle(): array
    {
        return $this->reports->overdue($this->clock->now());
    }
}
