<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class rol extends Model
{
    protected $table = 'roles';
    protected $fillable = [
        'nombre',
    ];
     
}
