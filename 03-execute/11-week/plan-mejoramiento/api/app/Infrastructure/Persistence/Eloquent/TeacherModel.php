<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mapeo Eloquent de `teachers` (data-model §4). El docente es un dato, no un usuario, y NO se
 * elimina (CA-05.3): no hay método ni ruta de borrado.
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
