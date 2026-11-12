<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\ActividadExtracurricular;
use Carbon\Carbon;

class UserProfile extends Model
{
    protected $fillable = [
        'user_id',
        'birthday',
        'description',
        'estado_sentimental',
        'actividad_extracurricular_id',
        'telefono',
        'genero',
        'ubicacion',
        'website',
        'foto_portada',
        'foto_portada_pos',
        'show_name',           
        'show_username',       
        'show_matricula',      
        'show_email',
        'show_phone',
        'show_birthday',
        'show_bio',
        'show_genero',
        'show_ubicacion',
        'show_website',
        'show_sentimental',
        'show_actividad',
        'show_hobbies', 
        'allow_messages_from_all',
    ];
 
    protected $casts = [
        'birthday' => 'date',
        'foto_portada_pos' => 'integer',
        'show_name' => 'boolean',        
        'show_username' => 'boolean',    
        'show_matricula' => 'boolean',   
        'show_email' => 'boolean',
        'show_phone' => 'boolean',
        'show_birthday' => 'boolean',
        'show_bio' => 'boolean',
        'show_genero' => 'boolean',
        'show_ubicacion' => 'boolean',
        'show_website' => 'boolean',
        'show_sentimental' => 'boolean',
        'show_actividad' => 'boolean',
        'show_hobbies' => 'boolean',
        'allow_messages_from_all' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actividadExtracurricular()
    {
        return $this->belongsTo(ActividadExtracurricular::class, 'actividad_extracurricular_id');
    }

    public function getBirthdayAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
    }
}