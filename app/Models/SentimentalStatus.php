<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SentimentalStatus extends Model
{
    protected $fillable = ['status'];

    public function profiles()
    {
        return $this->hasMany(UserProfile::class, 'sentimental_status_id');
    }
}
