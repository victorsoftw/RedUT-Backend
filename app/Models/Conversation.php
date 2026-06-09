<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = [
        'user1_id',
        'user2_id',
        'last_message_at',
        'deleted_by',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    /**
     * Usuario 1
     */
    public function user1()
    {
        return $this->belongsTo(User::class, 'user1_id');
    }

    /**
     * Usuario 2
     */
    public function user2()
    {
        return $this->belongsTo(User::class, 'user2_id');
    }

    /**
     * Mensajes de la conversación
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Último mensaje
     */
    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * Obtener el otro usuario en la conversación
     */
    public function getOtherUser($userId)
    {
        return $this->user1_id === $userId ? $this->user2 : $this->user1;
    }

    /**
     * Mensajes no leídos para un usuario
     */
    public function unreadCount($userId)
    {
        return $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('leido', false)
            ->count();
    }

    /**
     * Obtener o crear conversación entre dos usuarios
     */
    public static function getOrCreate($userId1, $userId2)
    {
        // SIEMPRE ordenar IDs (menor primero)
        $ids = [$userId1, $userId2];
        sort($ids);
        
        return self::firstOrCreate(
            [
                'user1_id' => $ids[0],
                'user2_id' => $ids[1],
            ],
            [
                'last_message_at' => null,
            ]
        );
    }

    /**
     * Buscar conversación entre dos usuarios
     */
    public static function findBetween($userId1, $userId2)
    {
        $ids = [$userId1, $userId2];
        sort($ids);
        
        return self::where('user1_id', $ids[0])
            ->where('user2_id', $ids[1])
            ->first();
    }
}