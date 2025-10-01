<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActividadExtracurricular extends Model
{
    protected $fillable = ['nombre'];

    public function profiles()
    {
        return $this->hasMany(UserProfile::class, 'actividad_extracurricular_id');
    }
}
