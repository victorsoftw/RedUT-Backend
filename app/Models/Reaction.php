<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reaction extends Model
{
    protected $table = 'reactions';
    protected $fillable = [
        'user_id',
        'post_id',
        'comment_id',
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
     * Post al que reaccionó
     */
    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Comentario al que reaccionó
     */
    public function comment()
    {
        return $this->belongsTo(Comment::class);
    }
}