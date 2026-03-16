<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceQuestion extends Model
{
    protected $table = 'marketplace_questions';

    protected $fillable = [
        'product_id',
        'user_id',
        'pregunta',
        'respuesta',
        'respondida_at',
    ];

    protected $casts = [
        'respondida_at' => 'datetime',
    ];

    /**
     * Producto al que pertenece la pregunta
     */
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    /**
     * Usuario que hizo la pregunta
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Verificar si fue respondida
     */
    public function isAnswered()
    {
        return !is_null($this->respuesta);
    }
}