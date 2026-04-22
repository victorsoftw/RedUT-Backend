<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use SebastianBergmann\CodeUnit\FunctionUnit;
use App\Models\User;

class UserTwoFactor extends Model
{
    protected $table = 'user_two_factor';

    protected $fillable = [
        'user_id',
        'secret',
        'enabled',
    ];

     public function user()
    {
        return $this->belongsTo(User::class);
    }
}
