<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UtProduct extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ut_products';

    protected $fillable = [
        'created_by',
        'titulo',
        'descripcion',
        'precio',
        'categoria_id',
        'estado',
        'stock',
        'vistas',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'stock'  => 'integer',
        'vistas' => 'integer',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by')
            ->select(['id', 'nombre', 'apellido_paterno', 'foto_perfil']);
    }

    public function images()
    {
        return $this->hasMany(UtProductImage::class, 'product_id')->orderBy('orden');
    }

    public function questions()
    {
        return $this->hasMany(UtProductQuestion::class, 'product_id')->latest();
    }

    public function categoria()
    {
        return $this->belongsTo(UtMarketCategory::class, 'categoria_id');
    }
}
