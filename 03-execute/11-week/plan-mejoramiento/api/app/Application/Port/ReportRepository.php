<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;

/**
 * Puerto de consultas de reporte (architecture §2). Son lecturas agregadas que leen de las líneas
 * de préstamo **congeladas** (RN-4, Art. VIII): el adaptador las resuelve con una consulta SQL con
 * `GROUP BY` y el orden ya aplicado. La aplicación no arma el agregado en memoria.
 */
interface ReportRepository
{
    /**
     * Equipos más solicitados en el rango `[from, to]`, una fila por equipo y nombre de categoría
     * congelado, de mayor a menor cantidad (CA-10.1). Rango sin préstamos: lista vacía (CA-10.2).
     *
     * @return list<MostRequestedRow>
     */
    public function mostRequested(\DateTimeImmutable $from, \DateTimeImmutable $to): array;

    /**
     * Líneas sin devolver con vencimiento anterior a `now`, ordenadas por más días de retraso
     * primero (CA-09.1, CA-09.2).
     *
     * @return list<OverdueRow>
     */
    public function overdue(\DateTimeImmutable $now): array;
}
