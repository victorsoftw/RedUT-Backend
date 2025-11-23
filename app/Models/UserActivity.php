<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivity extends Model
{
    protected $fillable = ['user_id', 'type', 'description', 'ip_address', 'user_agent', 'created_at', 'updated_at',];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
