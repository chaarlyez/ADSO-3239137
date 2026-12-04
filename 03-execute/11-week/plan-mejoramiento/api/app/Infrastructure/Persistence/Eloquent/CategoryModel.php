<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent mapping of `categories` (data-model §2). It is INFRASTRUCTURE: the domain does not know
 * it (Art. I–II). The catalog is seeded by the migration; the API neither creates nor deletes it.
 */
class CategoryModel extends Model
{
    protected $table = 'categories';

    public $timestamps = false;

    protected $fillable = ['code', 'name'];

    public function equipment(): HasMany
    {
        return $this->hasMany(EquipmentModel::class, 'category_id');
    }
}
