<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActividadExtracurricular extends Model
{
    use HasFactory;

    protected $table = 'actividades_extracurriculares';

    protected $fillable = ['nombre'];

    public $timestamps = true;

    /**
     * Relación: Una actividad puede ser usada por muchos perfiles
     */
    public function userProfiles()
    {
        return $this->hasMany(UserProfile::class, 'actividad_extracurricular_id');
    }
}