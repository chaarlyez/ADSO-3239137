<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ValidationException;
use App\Application\Port\ReportRepository;

/**
 * Report of the most-requested equipment within a range (HU-10, admin only). One row per equipment
 * and **frozen** category name, with the number of times loaned, from most to least (CA-10.1). An
 * inverted range (end before start) is rejected (CA-10.2, 422); a range with no loans returns an
 * empty list, not an error. The aggregate is resolved by the adapter reading from the frozen lines,
 * which is why a closed period does not change even if the equipment or its category is later
 * renamed (CA-10.4).
 */
final readonly class MostRequestedReportService
{
    public function __construct(private ReportRepository $reports)
    {
    }

    /**
     * @return list<\App\Application\Report\MostRequestedRow>
     */
    public function handle(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        if ($to < $from) {
            throw new ValidationException('La fecha final no puede ser anterior a la inicial.');
        }

        return $this->reports->mostRequested($from, $to);
    }
}
