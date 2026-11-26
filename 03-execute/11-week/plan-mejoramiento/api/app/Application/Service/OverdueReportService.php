<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\Clock;
use App\Application\Port\ReportRepository;

/**
 * Lista los equipos vencidos (HU-09): líneas sin devolver cuyo vencimiento ya pasó respecto del
 * instante actual, con equipo, docente y días de retraso, ordenadas por más retraso primero
 * (CA-09.1, CA-09.2). El «ahora» viene del reloj del dominio (RN-6, UTC).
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
