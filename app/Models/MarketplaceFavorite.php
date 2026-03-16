<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceFavorite extends Model
{
    protected $table = 'marketplace_favorites';

    protected $fillable = [
        'user_id',
        'product_id',
    ];

    /**
     * Usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Producto
     */
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }
}