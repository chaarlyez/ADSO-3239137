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
 * Creates an equipment item (HU-03, admin only). The available units start equal to the total
 * (CA-03.1), an invariant enforced by the {@see Equipment} entity. The reference is normalized and
 * validated as a value object (CA-03.2); its uniqueness among active equipment is guaranteed by the
 * database's partial index (data-model §9) and surfaces as a conflict from the adapter. The optional
 * photo is stored as an opaque key (CA-03.4).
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
