<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GlobalMessage extends Model
{
    use SoftDeletes;

    protected $table = 'global_messages';

    protected $fillable = [
        'user_id',
        'user_nombre',
        'user_username',
        'chat_type',
        'universidad_id',
        'contenido',
        'is_anonymous',
        'reply_to_message_id',
        'tiene_multimedia',
        'moderado',
        'razon_moderacion',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'tiene_multimedia' => 'boolean',
        'moderado' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['is_egresado'];

    /**
     * Usuario que envió (puede ser null si fue eliminado)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Universidad (para chats universitarios)
     */
    public function universidad()
    {
        return $this->belongsTo(Universidad::class);
    }

    /**
     * Mensaje al que responde
     */
    public function replyTo()
    {
        return $this->belongsTo(GlobalMessage::class, 'reply_to_message_id');
    }

    /**
     * Respuestas a este mensaje
     */
    public function replies()
    {
        return $this->hasMany(GlobalMessage::class, 'reply_to_message_id');
    }

    /**
     * Reacciones al mensaje
     */
    public function reactions()
    {
        return $this->hasMany(GlobalMessageReaction::class, 'global_message_id');
    }

    /**
     * Multimedia del mensaje
     */
    public function media()
    {
        return $this->hasMany(GlobalMessageMedia::class, 'global_message_id');
    }

    /**
     * Scope: Solo no moderados
     */
    public function scopeNotModerated($query)
    {
        return $query->where('moderado', false);
    }

    /**
     * Scope: Chat universitario
     */
    public function scopeUniversidad($query, $universidadId)
    {
        return $query->where('chat_type', 'universidad')
            ->where('universidad_id', $universidadId);
    }

    /**
     * Scope: Chat global
     */
    public function scopeGlobal($query)
    {
        return $query->where('chat_type', 'global');
    }

    /**
     * Obtener nombre del usuario (incluso si fue eliminado)
     */
    public function getUserDisplayName()
    {
        if ($this->is_anonymous) {
            return 'Anónimo';
        }

        // Si usuario existe, usar datos actuales
        if ($this->user) {
            return $this->user->nombre;
        }

        // Si usuario fue eliminado, usar datos guardados
        return $this->user_nombre ?? 'Usuario eliminado';
    }

    /**
     * Obtener username (incluso si fue eliminado)
     */
    public function getUserDisplayUsername()
    {
        if ($this->is_anonymous) {
            return 'anonimo';
        }

        if ($this->user) {
            return $this->user->username;
        }

        return $this->user_username ?? 'eliminado';
    }

    /**
     * Verificar si el usuario fue eliminado
     */
    public function isUserDeleted()
    {
        return !$this->is_anonymous && !is_null($this->user_id) && is_null($this->user);
    }

    /**
     * Verificar si usuario reaccionó
     */
    public function hasReactionFrom($userId)
    {
        return $this->reactions()->where('user_id', $userId)->exists();
    }

    /**
     * Obtener reacción del usuario
     */
    public function getUserReaction($userId)
    {
        return $this->reactions()->where('user_id', $userId)->first();
    }

    /**
     * Getter virtual (RF-155) para is_egresado
     */
    public function getIsEgresadoAttribute()
    {
        if ($this->is_anonymous) {
            return false;
        }

        // Si el usuario fue desactivado/borrado por egreso
        if (is_null($this->user)) {
            return true;
        }

        // Si el usuario sigue existiendo pero su estado ya es egresado
        return $this->user->estado === 'egresado';
    }
}