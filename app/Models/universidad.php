<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class universidad extends Model
{
    protected $table = 'universidades';
    protected $fillable = [
        'nombre',
        'nombre_corto',
        'dominio',
        'codigo',
        'patron_matricula',
        'longitud_prefijo',
    ];
        
}
