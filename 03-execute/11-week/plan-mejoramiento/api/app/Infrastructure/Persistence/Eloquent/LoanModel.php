<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mapeo Eloquent de `loans` (data-model §6). El préstamo NO se edita ni se borra (CA-06.7). Su
 * estado (open/overdue/closed) NO es columna: se calcula desde las líneas (Art. VII).
 */
class LoanModel extends Model
{
    protected $table = 'loans';

    public $timestamps = false;

    protected $fillable = ['teacher_id', 'created_by', 'loaned_at'];

    protected function casts(): array
    {
        return [
            'loaned_at' => 'immutable_datetime',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(TeacherModel::class, 'teacher_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(UserModel::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(LoanLineModel::class, 'loan_id');
    }
}
