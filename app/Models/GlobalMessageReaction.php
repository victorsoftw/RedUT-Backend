<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalMessageReaction extends Model
{
    protected $table = 'global_message_reactions';

    protected $fillable = [
        'user_id',
        'global_message_id',
        'emoji',
    ];

    /**
     * Usuario que reaccionó
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mensaje al que reaccionó
     */
    public function message()
    {
        return $this->belongsTo(GlobalMessage::class, 'global_message_id');
    }
}