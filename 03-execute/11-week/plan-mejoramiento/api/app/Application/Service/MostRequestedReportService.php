<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ValidationException;
use App\Application\Port\ReportRepository;

/**
 * Reporte de equipos más solicitados en un rango (HU-10, solo admin). Una fila por equipo y nombre
 * de categoría **congelado**, con la cantidad de veces prestado, de mayor a menor (CA-10.1). Un rango
 * invertido (fin antes del inicio) se rechaza (CA-10.2, 422); un rango sin préstamos devuelve lista
 * vacía, no error. El agregado lo resuelve el adaptador leyendo de las líneas congeladas, por eso un
 * periodo cerrado no cambia aunque luego se renombre el equipo o su categoría (CA-10.4).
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
