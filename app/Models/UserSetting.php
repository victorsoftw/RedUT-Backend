<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    protected $fillable = [
        'user_id',
        'show_online_status',
        'private_account',
        'allow_message_requests',
        'allow_tagging',
        'notification_preferences',
    ];

    protected $casts = [
        'show_online_status' => 'boolean',
        'private_account' => 'boolean',
        'allow_message_requests' => 'boolean',
        'notification_preferences' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}