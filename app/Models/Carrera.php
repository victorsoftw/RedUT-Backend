<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrera extends Model
{
    protected $fillable = ['name', 'direccion_academica_id'];
    
    public function direccionAcademica()
    {
        return $this->belongsTo(DireccionAcademica::class, 'direccion_academica_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'carrera_id');
    }
}
