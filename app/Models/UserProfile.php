<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\ActividadExtracurricular;
use App\Models\SentimentalStatus;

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
}

