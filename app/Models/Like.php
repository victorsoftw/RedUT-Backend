<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Like extends Model
{
    protected $fillable = [
        'user_id',
        'post_id',   
        'comment_id',
        'reply_id',
    ];

    /**
     * Post al que se dio like
     */
    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Comentario al que se dio like
     */
    public function comment()
    {
        return $this->belongsTo(Comment::class);
    }

    /**
     * Respuesta a la que se dio like
     */
    public function reply()
    {
        return $this->belongsTo(CommentReply::class, 'reply_id');
    }

    /**
     * Usuario que dio like
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}