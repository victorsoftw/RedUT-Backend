<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarreraPrefijoMatricula extends Model
{
    use HasFactory;

    protected $table = 'carrera_prefijos_matricula';

    protected $fillable = [
        'universidad_id',
        'carrera_id',
        'prefijo',

    ];

    public function universidad() 
    { 
        return $this->belongsTo(Universidad::class); 
    }
    public function carrera() 
    { 
        return $this->belongsTo(Carrera::class); 
    }
}
