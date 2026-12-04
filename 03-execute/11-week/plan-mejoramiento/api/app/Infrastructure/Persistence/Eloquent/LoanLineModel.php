<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eloquent mapping of `loan_lines` (data-model §7). Each line FREEZES the name, reference and
 * category at the instant of the loan (RN-4, ADR-004); the report reads from here, not from the live
 * catalog. There is no status or days-late column: they are computed (Art. VII).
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
