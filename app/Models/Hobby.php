<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hobby extends Model
{
    protected $fillable = ['nombre'];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_hobbies');
    }
}
