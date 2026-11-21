<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mapeo Eloquent de `users` (data-model §3). `password_hash` queda OCULTO: nunca viaja en una
 * respuesta ni se registra (Art. IX, RNF-3). `created_at` lo pone el `DEFAULT now()` de la base.
 */
class UserModel extends Model
{
    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = ['username', 'password_hash', 'role'];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LoanModel::class, 'created_by');
    }
}
