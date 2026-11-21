<?php

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mapeo Eloquent de `categories` (data-model §2). Es INFRAESTRUCTURA: el dominio no lo conoce
 * (Art. I–II). El catálogo lo siembra la migración; la API no lo crea ni lo borra.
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
