<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnonymousMessageQuota extends Model
{
    protected $table = 'anonymous_message_quota';

    protected $fillable = [
        'user_id',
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
    public static function canSendAnonymousToday($userId)
    {
        $today = now()->toDateString();
        
        $quota = self::where('user_id', $userId)
            ->where('fecha', $today)
            ->first();

        return !$quota || $quota->mensajes_anonimos < 1;
    }

    /**
     * Incrementar contador de mensajes anónimos
     */
    public static function incrementToday($userId)
    {
        $today = now()->toDateString();
        
        $quota = self::firstOrCreate(
            ['user_id' => $userId, 'fecha' => $today],
            ['mensajes_anonimos' => 0]
        );

        $quota->increment('mensajes_anonimos');
    }
}