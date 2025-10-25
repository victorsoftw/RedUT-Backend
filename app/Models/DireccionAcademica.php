<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DireccionAcademica extends Model
{
    protected $table = 'direcciones_academicas';
    protected $fillable = ['name'];

    public function universidad() 
    {
        return $this->belongsTo(Universidad::class, 'universidad_id');
    }

    public function carreras() 
    {
        return $this->hasMany(Carrera::class, 'direccion_academica_id');
    }
    
    public function users()
    {
        return $this->hasMany(User::class, 'direccion_academica_id');
    }
}
