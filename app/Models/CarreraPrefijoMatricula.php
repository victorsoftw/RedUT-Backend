<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarreraPrefijoMatricula extends Model
{
    protected $table = 'carrera_prefijos_matricula';

    protected $fillable = [
        'universidad_id',
        'carrera_id',
        'prefijo',
    ];
}
