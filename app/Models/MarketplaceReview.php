<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceReview extends Model
{
    protected $table = 'marketplace_reviews';

    protected $fillable = [
        'seller_id',
        'buyer_id',
        'product_id',
        'calificacion',
        'comentario',
    ];

    protected $casts = [
        'calificacion' => 'integer',
    ];

    /**
     * Vendedor calificado
     */
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Comprador que califica
     */
    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * Producto relacionado
     */
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }
}