<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent mapping of `teachers` (data-model §4). The teacher is data, not a user, and is NOT
 * deleted (CA-05.3): there is no delete method or route.
 */
class TeacherModel extends Model
{
    protected $table = 'teachers';

    public $timestamps = false;

    protected $fillable = ['name', 'document'];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LoanModel::class, 'teacher_id');
    }
}
