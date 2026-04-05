<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    protected $fillable = [
        'user_id',
        'dark_mode',
        'post_privacy',
        'allow_mentions',
        'show_online_status',
    ];

    protected $casts = [
        'dark_mode' => 'boolean',
        'allow_mentions' => 'boolean',
        'show_online_status' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}