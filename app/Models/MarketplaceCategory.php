<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceCategory extends Model
{
    protected $table = 'marketplace_categories';

    protected $fillable = [
        'nombre',
        'icono',
        'restringida',
        'evento_activo',
    ];

    protected $casts = [
        'restringida'   => 'boolean',
        'evento_activo' => 'boolean',
    ];

    /**
     * Productos de esta categoría
     */
    public function products()
    {
        return $this->hasMany(MarketplaceProduct::class, 'category_id');
    }
}
