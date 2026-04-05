<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageMedia extends Model
{
    protected $table = 'message_media';

    protected $fillable = [
        'message_id',
        'file_path',
        'type' // e.g., 'image', 'video'
    ];

    public function message()
    {
        return $this->belongsTo(Message::class);
    }
}
