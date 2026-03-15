<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Carrera extends Model
{
    use SoftDeletes;
    protected $table = 'carreras';
    protected $fillable = ['name', 'direccion_academica_id', 'nivel_estudio_id'];
    
    public function direccionAcademica()
    {
        return $this->belongsTo(DireccionAcademica::class, 'direccion_academica_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'carrera_id');
    }

    public function nivelEstudio()
    {
        return $this->belongsTo(NivelEstudio::class, 'nivel_estudio_id');
    }
}
