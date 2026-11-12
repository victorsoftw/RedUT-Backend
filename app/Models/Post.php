<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Notification;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
    'user_id',
    'texto',
    'tiene_video',
    'alcance',
    'video_url',
    'video_duracion',
    'video_tamano_mb',
    ];

    protected $casts = [
        'tiene_video' => 'boolean',
        'video_duracion' => 'float',
        'video_tamano_mb' => 'float',
    ];

    protected static function booted()
    {
        static::deleted(function ($post) {
            Notification::where('related_type', 'post')->where('related_id', $post->id)->delete();
        });
    }

    // ============================================
    // RELACIONES
    // ============================================

    /**
     * Usuario que creó el post
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Imágenes del post
     */
    public function images()
    {
        return $this->hasMany(PostImage::class);
    }

    // MÉTODOS ÚTILES:
    public function hasVideo()
    {
        return !is_null($this->video_url);
    }

    public function hasImages()
    {
        return $this->images()->count() > 0;
    }

    public function isTextOnly()
    {
        return !$this->hasVideo() && !$this->hasImages();
    }

    /**
     * Hashtags del post
     */
    public function hashtags()
    {
        return $this->belongsToMany(Hashtag::class, 'post_hashtag');
    }

    /**
     * Likes del post
     */
    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    /**
     * Reacciones del post (emojis)
     */
    public function reactions()
    {
        return $this->hasMany(Reaction::class);
    }

    /**
     * Comentarios del post
     */
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // ============================================
    // MÉTODOS DE AYUDA
    // ============================================

    /**
     * Verificar si un usuario le dio like al post
     */
    public function isLikedBy($userId)
    {
        return $this->likes()->where('user_id', $userId)->exists();
    }

    /**
     * Contar total de likes
     */
    public function likesCount()
    {
        return $this->likes()->count();
    }

    /**
     * Contar total de comentarios
     */
    public function commentsCount()
    {
        return $this->comments()->count();
    }

    /**
     * Obtener reacción del usuario (si existe)
     */
    public function getUserReaction($userId)
    {
        return $this->reactions()->where('user_id', $userId)->first();
    }

    // ============================================
    // SCOPES
    // ============================================

    /**
     * Scope: Posts con todas las relaciones cargadas
     */
    /** ¿Ya existe la columna alcance? (por si aún no se corre la migración en local) */
    public static function tieneAlcance(): bool
    {
        static $tiene = null;
        return $tiene ??= \Illuminate\Support\Facades\Schema::hasColumn('posts', 'alcance');
    }

    /**
     * Solo las publicaciones que $viewer puede ver:
     * las de alcance 'todas' + las de 'universidad' de SU misma universidad.
     */
    public function scopeVisiblePara($query, User $viewer)
    {
        if (!self::tieneAlcance()) return $query;

        $miUni = $viewer->universidadActualId();
        return $query->where(function ($q) use ($miUni) {
            $q->where('alcance', '!=', 'universidad')
              ->orWhereNull('alcance')
              ->orWhereHas('user', fn($u) => $u->deUniversidad($miUni));
        });
    }

    /** ¿$viewer puede ver esta publicación? */
    public function esVisiblePara(User $viewer): bool
    {
        if (!self::tieneAlcance() || $this->alcance !== 'universidad') return true;
        $autor = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        return $autor && $autor->universidadActualId() === $viewer->universidadActualId();
    }

    public function scopeWithAllRelations($query)
    {
        return $query->with([
            'user:id,nombre,username,foto,carrera_id',
            'user.carrera:id,nombre',
            'images:id,post_id,imagen_url',
            'hashtags:id,nombre',
            'likes:id,post_id,user_id',
            'comments.user:id,nombre,username,foto',
            'comments.replies.user:id,nombre,username,foto',
        ]);
    }

    /**
     * Scope: Posts recientes primero
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope: Posts de usuarios seguidos
     */
    public function scopeFromFollowing($query, $userId)
    {
        return $query->whereIn('user_id', function($subQuery) use ($userId) {
            $subQuery->select('followed_id')
                ->from('followers')
                ->where('follower_id', $userId);
        });
    }

    /**
     * Scope: Posts de la misma carrera
     */
    public function scopeFromSameCareer($query, $carreraId)
    {
        return $query->whereHas('user', function($q) use ($carreraId) {
            $q->where('carrera_id', $carreraId);
        });
    }
}