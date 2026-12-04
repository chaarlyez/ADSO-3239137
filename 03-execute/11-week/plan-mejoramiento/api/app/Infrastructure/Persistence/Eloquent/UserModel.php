<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent mapping of `users` (data-model §3). `password_hash` stays HIDDEN: it never travels in a
 * response nor is it logged (Art. IX, RNF-3). `created_at` is set by the database's `DEFAULT now()`.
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
