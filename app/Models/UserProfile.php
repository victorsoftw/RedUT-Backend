<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\ActividadExtracurricular;
use App\Models\SentimentalStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class UserProfile extends Model
{
      protected $fillable = [
        'user_id',
        'birthday',
        'description',
        'sentimental_status_id',
        'actividad_extracurricular_id',
        'telefono',
        'genero',
        'ubicacion',
        'website',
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
        'show_username',
        'foto_portada',
    ];

    protected $casts = [
    'birthday' => 'date',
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
    'show_username' => 'boolean',
    ];  

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actividadExtracurricular()
    {
        return $this->belongsTo(ActividadExtracurricular::class, 'actividad_extracurricular_id');
    }

    public function sentimentalStatus()
    {
        return $this->belongsTo(SentimentalStatus::class, 'sentimental_status_id');
    }
    public function getBirthdayAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
    }
}
