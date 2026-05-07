<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Notification;

class Comment extends Model
{
    use SoftDeletes;
    
    protected $table = 'comments';
    protected $fillable = [
        'post_id',
        'user_id',
        'contenido',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::deleted(function ($comment) {
            Notification::where('related_type', 'comment')->where('related_id', $comment->id)->delete();
        });
    }

    // ============================================
    // RELACIONES
    // ============================================

    /**
     * Post al que pertenece el comentario
     */
    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Usuario que hizo el comentario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Respuestas al comentario
     */
    public function replies()
    {
        return $this->hasMany(CommentReply::class);
    }

    /**
     * Likes del comentario
     */
    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    /**
     * Reacciones del comentario
     */
    public function reactions()
    {
        return $this->hasMany(Reaction::class);
    }

    // ============================================
    // MÉTODOS DE AYUDA
    // ============================================

    /**
     * Verificar si un usuario le dio like
     */
    public function isLikedBy($userId)
    {
        return $this->likes()->where('user_id', $userId)->exists();
    }

    /**
     * Contar likes
     */
    public function likesCount()
    {
        return $this->likes()->count();
    }

    /**
     * Contar respuestas
     */
    public function repliesCount()
    {
        return $this->replies()->count();
    }
}