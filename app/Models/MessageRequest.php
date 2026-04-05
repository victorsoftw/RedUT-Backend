<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageRequest extends Model
{
    protected $fillable = [
        'sender_id',
        'receiver_id',
        'status',
        'messages_count',
        'accepted_at',
        'rejected_at'
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
