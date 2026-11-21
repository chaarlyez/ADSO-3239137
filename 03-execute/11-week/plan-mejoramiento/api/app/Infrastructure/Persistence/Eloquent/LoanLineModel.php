<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mapeo Eloquent de `loan_lines` (data-model §7). Cada línea CONGELA nombre, referencia y
 * categoría del instante del préstamo (RN-4, ADR-004); el reporte lee de aquí, no del catálogo
 * vivo. No hay columna de estado ni de días de retraso: se calculan (Art. VII).
 */
class LoanLineModel extends Model
{
    protected $table = 'loan_lines';

    public $timestamps = false;

    protected $fillable = [
        'loan_id',
        'equipment_id',
        'equipment_name',
        'equipment_reference',
        'category_name',
        'due_at',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'immutable_datetime',
            'returned_at' => 'immutable_datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(LoanModel::class, 'loan_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentModel::class, 'equipment_id');
    }
}
