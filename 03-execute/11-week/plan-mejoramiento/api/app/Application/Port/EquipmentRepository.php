<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Query\Paginated;
use App\Domain\Catalog\Equipment;

/**
 * Puerto de persistencia de equipos (architecture §2). Habla en entidades del dominio, nunca en
 * modelos Eloquent. El descuento y la devolución de una unidad son **atómicos** (un UPDATE
 * condicional en el adaptador): ahí descansa la concurrencia de la última unidad (RNF-2, ADR-002).
 */
interface EquipmentRepository
{
    /** Crea o actualiza el equipo y lo devuelve con su id asignado. */
    public function save(Equipment $equipment): Equipment;

    /** El equipo activo con ese id, o `null` si no existe o está dado de baja (CA-04.3). */
    public function findActiveById(int $id): ?Equipment;

    /** El equipo con ese id aunque esté dado de baja (para líneas de préstamos pasados). */
    public function findById(int $id): ?Equipment;

    /**
     * Búsqueda paginada de equipos **activos** por texto parcial en nombre o referencia y categoría,
     * ordenada por nombre (CA-04.1, CA-04.2).
     *
     * @return Paginated<Equipment>
     */
    public function search(?string $text, ?int $categoryId, int $page, int $size): Paginated;

    /**
     * Descuenta una unidad de forma atómica: `true` si había disponible y se descontó, `false` si
     * no quedaban unidades (CA-06.3). Solo un prestador gana la última unidad (RNF-2).
     */
    public function decrementAvailable(int $equipmentId): bool;

    /** Devuelve una unidad; la base impide superar el total (CA-07.3). */
    public function incrementAvailable(int $equipmentId): void;
}
