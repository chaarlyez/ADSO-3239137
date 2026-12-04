<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent mapping of `equipment` (data-model §5). LOGICAL deletion: `deleted_at` marks inactive but
 * keeps the equipment for past loans (ADR-003). Explicit `$table` because "equipment" does not
 * pluralize.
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

    /** Only active equipment (not retired): the live catalog (CA-04.1). */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }
}
