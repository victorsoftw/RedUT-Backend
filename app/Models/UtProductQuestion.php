<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UtProductQuestion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ut_product_questions';

    protected $fillable = [
        'product_id',
        'user_id',
        'pregunta',
        'respuesta',
        'respondido_at',
    ];

    protected $casts = [
        'respondido_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(UtProduct::class, 'product_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')
            ->select(['id', 'nombre', 'apellido_paterno', 'foto_perfil']);
    }
}
