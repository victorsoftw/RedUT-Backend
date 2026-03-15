<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Hobby extends Model
{
    use HasFactory;
    protected $table = 'hobbies';
    protected $fillable = ['nombre'];

    public $timestamps = true;

    /**
     * Relación: Un hobby puede pertenecer a muchos usuarios
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_hobbies')
            ->withTimestamps();
    }

    /**
     * Relación: Registros de user_hobbies
     */
    public function userHobbies()
    {
        return $this->hasMany(UserHobby::class);
    }
}