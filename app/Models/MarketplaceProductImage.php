<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketplaceProductImage extends Model
{
    use SoftDeletes;

    protected $table = 'marketplace_product_images';

    protected $fillable = [
        'product_id',
        'imagen_url',
        'orden',
    ];

    protected $casts = [
        'orden' => 'integer',
    ];

    /**
     * Producto al que pertenece
     */
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }
}