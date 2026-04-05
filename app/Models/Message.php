<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'contenido',
        'tiene_multimedia', // NUEVO
        'leido',
        'leido_at',
        'deleted_by',       // NUEVO
        'deleted_for_all_at',// NUEVO
        'reply_to_message_id',// NUEVO
        'editado',          // NUEVO
        'editado_at',       // NUEVO
        'contenido_original',// NUEVO
    ];

    protected $casts = [
        'tiene_multimedia' => 'boolean',
        'leido' => 'boolean',
        'leido_at' => 'datetime',
        'deleted_by' => 'array',
        'deleted_for_all_at' => 'datetime',
        'editado' => 'boolean',
        'editado_at' => 'datetime',
    ];

    /**
     * Conversación del mensaje
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Usuario que envió el mensaje
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Marcar como leído
     */
    public function markAsRead()
    {
        if (!$this->leido) {
            $this->update([
                'leido' => true,
                'leido_at' => now(),
            ]);
        }
    }

    /**
     * Archivos multimedia del mensaje
     */
    public function media()
    {
        return $this->hasMany(MessageMedia::class);
    }

    /**
     * Mensaje al que responde
     */
    public function replyTo()
    {
        return $this->belongsTo(Message::class, 'reply_to_message_id');
    }
}