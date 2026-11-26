<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\NotFoundException;
use App\Application\Port\CategoryRepository;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\PhotoStorage;
use App\Domain\Catalog\Equipment;
use App\Domain\Catalog\Reference;

/**
 * Crea un equipo (HU-03, solo admin). Las unidades disponibles arrancan iguales al total (CA-03.1),
 * invariante que impone la entidad {@see Equipment}. La referencia se normaliza y valida como objeto
 * de valor (CA-03.2); su unicidad entre equipos activos la garantiza el índice parcial de la base
 * (data-model §9) y aflora como conflicto desde el adaptador. La foto opcional se guarda como clave
 * opaca (CA-03.4).
 */
final readonly class CreateEquipmentService
{
    public function __construct(
        private EquipmentRepository $equipment,
        private CategoryRepository $categories,
        private PhotoStorage $photos,
    ) {
    }

    public function handle(
        string $name,
        string $referenceRaw,
        int $categoryId,
        int $totalUnits,
        ?string $photoBinary = null,
        ?string $photoExtension = null,
    ): Equipment {
        if ($this->categories->findById($categoryId) === null) {
            throw new NotFoundException('La categoría indicada no existe.');
        }

        $reference = Reference::fromInput($referenceRaw);

        $photoKey = null;
        if ($photoBinary !== null) {
            $photoKey = $this->photos->store($photoBinary, $photoExtension ?? '');
        }

        $equipment = Equipment::create($name, $reference, $categoryId, $totalUnits, $photoKey);

        return $this->equipment->save($equipment);
    }
}
