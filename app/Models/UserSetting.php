<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    protected $fillable = [
        'user_id',
        'dark_mode',
        'email_notifications',
        'push_notifications',
        'show_online_status',
        'allow_friend_requests',
        'allow_tagging',
        'private_account',
        'language',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
