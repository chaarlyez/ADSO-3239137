<?php

declare(strict_types=1);

namespace App\Application\Report;

/**
 * Una fila del listado de vencidos (HU-09, CA-09.1): una línea sin devolver cuyo vencimiento ya
 * pasó, con el equipo (congelado), el docente y los días de retraso. El listado se ordena por más
 * días de retraso primero (CA-09.2); ese orden lo fija el adaptador de consulta.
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
