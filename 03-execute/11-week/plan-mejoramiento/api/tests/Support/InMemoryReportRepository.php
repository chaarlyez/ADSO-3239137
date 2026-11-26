<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\ReportRepository;
use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;

/**
 * Reportes servidos desde listas preparadas por la prueba. El agregado real (GROUP BY sobre las
 * líneas congeladas, con su orden) lo hace el adaptador SQL; aquí se comprueba que el servicio
 * delega, respeta el rango y no inventa filas. Devuelve lo cargado solo si el rango es coherente.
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
