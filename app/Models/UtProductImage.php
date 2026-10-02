<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UtProductImage extends Model
{
    use HasFactory;

    protected $table = 'ut_product_images';

    protected $fillable = [
        'product_id',
        'imagen_url',
        'orden',
    ];

    public function product()
    {
        return $this->belongsTo(UtProduct::class, 'product_id');
    }
}
