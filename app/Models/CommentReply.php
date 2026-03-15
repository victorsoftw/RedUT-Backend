<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommentReply extends Model
{
    protected $table = 'comment_replies';
    protected $fillable = [
        'comment_id',
        'user_id',
        'contenido',
        'reply_to_user_id',
    ];

    public function comment()
    {
        return $this->belongsTo(Comment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function replyToUser()
    {
        return $this->belongsTo(User::class, 'reply_to_user_id');
    }
}
