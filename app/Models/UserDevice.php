<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserDevice extends Model 
{
     use HasFactory;

    protected $fillable = [
        'user_id',
        'device_id',
        'token_id',
        'device_name',
        'ip_address',
        'user_agent',
        'last_used_at',
        'trusted',
    ];

    protected $casts = [
        'trusted' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    // Relación inversa con User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
