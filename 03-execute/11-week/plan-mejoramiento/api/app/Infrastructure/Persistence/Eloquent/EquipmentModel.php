<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mapeo Eloquent de `equipment` (data-model §5). Baja LÓGICA: `deleted_at` marca inactivo pero
 * conserva el equipo para los préstamos pasados (ADR-003). `$table` explícito porque "equipment"
 * no se pluraliza.
 */
class EquipmentModel extends Model
{
    protected $table = 'equipment';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'reference',
        'category_id',
        'total_units',
        'available_units',
        'photo_key',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'total_units' => 'integer',
            'available_units' => 'integer',
            'deleted_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryModel::class, 'category_id');
    }

    public function loanLines(): HasMany
    {
        return $this->hasMany(LoanLineModel::class, 'equipment_id');
    }

    /** Solo equipos activos (no dados de baja): el catálogo vivo (CA-04.1). */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }
}
