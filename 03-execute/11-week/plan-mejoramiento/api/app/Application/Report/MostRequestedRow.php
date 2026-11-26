<?php

declare(strict_types=1);

namespace App\Application\Report;

/**
 * Una fila del reporte de más solicitados (HU-10, CA-10.1): un equipo con su **nombre de categoría
 * congelado** y la cantidad de veces prestado en el rango. Los nombres salen de las líneas de
 * préstamo (congeladas), no del catálogo vivo, por eso el reporte de un periodo cerrado no cambia
 * aunque luego se renombre el equipo o su categoría (CA-10.4, Art. VIII, ADR-004).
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
