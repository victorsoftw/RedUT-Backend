<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Notification;

class CommentReply extends Model
{
    protected $table = 'comment_replies';
    protected $fillable = [
        'comment_id',
        'user_id',
        'contenido',
        'reply_to_user_id',
    ];

    protected static function booted()
    {
        static::deleted(function ($reply) {
            Notification::where('related_type', 'comment_reply')->where('related_id', $reply->id)->delete();
        });
    }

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
