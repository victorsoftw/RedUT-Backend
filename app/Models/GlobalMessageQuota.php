<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalMessageQuota extends Model
{
    protected $table = 'anonymous_message_quota';

    protected $fillable = [
        'user_id',
        'chat_type',
        'fecha',
        'mensajes_anonimos',
    ];

    protected $casts = [
        'fecha' => 'date',
        'mensajes_anonimos' => 'integer',
    ];

    /**
     * Usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Verificar si puede enviar mensaje anónimo hoy
     */
    public static function canSendAnonymousToday($userId, $chatType = 'global')
    {
        $today = now()->toDateString();
        
        $quota = self::where('user_id', $userId)
            ->where('chat_type', $chatType)
            ->where('fecha', $today)
            ->first();

        return !$quota || $quota->mensajes_anonimos < 1;
    }

    /**
     * Incrementar contador de mensajes anónimos
     */
    public static function incrementToday($userId, $chatType = 'global')
    {
        $today = now()->toDateString();
        
        $quota = self::firstOrCreate(
            ['user_id' => $userId, 'chat_type' => $chatType, 'fecha' => $today],
            ['mensajes_anonimos' => 0]
        );

        $quota->increment('mensajes_anonimos');
    }
}