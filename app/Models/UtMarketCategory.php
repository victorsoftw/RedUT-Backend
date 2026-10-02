<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UtMarketCategory extends Model
{
    protected $table = 'ut_market_categories';

    protected $fillable = [
        'nombre',
        'slug',
        'icono',
        'orden',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden'  => 'integer',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(UtProduct::class, 'categoria_id');
    }
}
