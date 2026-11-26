<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\EquipmentRepository;
use App\Application\Query\Paginated;

/**
 * Busca equipos **activos** por texto parcial en nombre o referencia y por categoría, ordenados por
 * nombre y paginados (HU-04, CA-04.1, CA-04.2). El tamaño de página se acota a 50 (RNF, contrato) y
 * la página mínima es 1; la respuesta incluye el total de coincidencias.
 */
final readonly class SearchEquipmentService
{
    private const MAX_SIZE = 50;

    public function __construct(private EquipmentRepository $equipment)
    {
    }

    public function handle(?string $text, ?int $categoryId, int $page, int $size): Paginated
    {
        $page = max(1, $page);
        $size = max(1, min(self::MAX_SIZE, $size));

        return $this->equipment->search($text, $categoryId, $page, $size);
    }
}
