<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceProductView extends Model
{
    protected $table = 'marketplace_product_views';

    protected $fillable = [
        'product_id',
        'user_id',
        'ip',
    ];

    /**
     * Producto visto
     */
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    /**
     * Usuario que vio
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}