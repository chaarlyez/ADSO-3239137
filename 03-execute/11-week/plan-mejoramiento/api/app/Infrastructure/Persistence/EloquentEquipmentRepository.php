<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Exception\ConflictException;
use App\Application\Port\EquipmentRepository;
use App\Application\Query\Paginated;
use App\Domain\Catalog\Equipment;
use App\Domain\Catalog\Reference;
use App\Infrastructure\Persistence\Eloquent\EquipmentModel;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Adaptador Eloquent del puerto {@see EquipmentRepository}. El descuento y la devolución de una unidad
 * son UPDATE condicionales atómicos: ahí descansa la concurrencia de la última unidad (RNF-2, ADR-002).
 * El `save` se usa solo para alta, cambio de total y baja lógica, nunca en el camino caliente del
 * préstamo, que pasa por {@see decrementAvailable()}.
 */
final class EloquentEquipmentRepository implements EquipmentRepository
{
    public function save(Equipment $equipment): Equipment
    {
        $model = $equipment->id() !== null
            ? EquipmentModel::query()->findOrFail($equipment->id())
            : new EquipmentModel();

        $model->name = $equipment->name();
        $model->reference = (string) $equipment->reference();
        $model->category_id = $equipment->categoryId();
        $model->total_units = $equipment->totalUnits();
        $model->available_units = $equipment->availableUnits();
        $model->photo_key = $equipment->photoKey();
        $model->deleted_at = $equipment->deletedAt();

        try {
            $model->save();
        } catch (UniqueConstraintViolationException) {
            // El índice parcial impide dos referencias iguales entre equipos activos (CA-03.2).
            throw new ConflictException('Ya existe un equipo activo con esa referencia.');
        }

        return $this->toDomain($model);
    }

    public function findActiveById(int $id): ?Equipment
    {
        $model = EquipmentModel::query()->active()->whereKey($id)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function findById(int $id): ?Equipment
    {
        $model = EquipmentModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function search(?string $text, ?int $categoryId, int $page, int $size): Paginated
    {
        $query = EquipmentModel::query()->active();
        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }
        if ($text !== null && $text !== '') {
            $like = '%' . $text . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('name', 'ilike', $like)->orWhere('reference', 'ilike', $like);
            });
        }

        $total = (clone $query)->count();
        $items = $query->orderBy('name')
            ->forPage($page, $size)
            ->get()
            ->map(fn (EquipmentModel $m): Equipment => $this->toDomain($m))
            ->all();

        return new Paginated($items, $total, $page, $size);
    }

    public function decrementAvailable(int $equipmentId): bool
    {
        // UPDATE … WHERE available_units > 0: solo un prestador gana la última unidad (RNF-2).
        $affected = EquipmentModel::query()
            ->whereKey($equipmentId)
            ->whereNull('deleted_at')
            ->where('available_units', '>', 0)
            ->update(['available_units' => DB::raw('available_units - 1')]);

        return $affected === 1;
    }

    public function incrementAvailable(int $equipmentId): void
    {
        // El `whereColumn` evita pasar del total; el CHECK de la base lo garantiza igual (CA-07.3).
        EquipmentModel::query()
            ->whereKey($equipmentId)
            ->whereColumn('available_units', '<', 'total_units')
            ->update(['available_units' => DB::raw('available_units + 1')]);
    }

    private function toDomain(EquipmentModel $model): Equipment
    {
        return new Equipment(
            (int) $model->id,
            $model->name,
            Reference::fromInput($model->reference),
            (int) $model->category_id,
            (int) $model->total_units,
            (int) $model->available_units,
            $model->photo_key,
            $model->deleted_at === null ? null : \DateTimeImmutable::createFromInterface($model->deleted_at),
        );
    }
}
