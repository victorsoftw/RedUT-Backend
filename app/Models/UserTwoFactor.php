<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTwoFactor extends Model
{
    protected $fillable = [
        'user_id',
        'secret',
        'enabled',
    ];
}
