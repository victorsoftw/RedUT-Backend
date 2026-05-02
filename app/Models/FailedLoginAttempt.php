<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FailedLoginAttempt extends Model
{
    public $timestamps = false; // Solo created_at

    protected $fillable = [
        'email',
        'user_id',
        'ip_address',
        'user_agent',
        'razon',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Usuario relacionado
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Registrar intento fallido
     */
    public static function log(
        string $email,
        string $razon,
        ?int $userId = null
    ): void {
        self::create([
            'email' => $email,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'razon' => $razon,
            'created_at' => now(),
        ]);
    }

    /**
     * Contar intentos recientes por IP
     */
    public static function recentAttemptsByIp(string $ip, int $minutes = 10): int
    {
        return self::where('ip_address', $ip)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->count();
    }

    /**
     * Contar intentos recientes por email
     */
    public static function recentAttemptsByEmail(string $email, int $minutes = 10): int
    {
        return self::where('email', $email)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->count();
    }

    /**
     * Verificar si debe bloquearse la IP (RF-367)
     */
    public static function shouldBlockIp(string $ip): bool
    {
        return self::recentAttemptsByIp($ip, 10) >= 5;
    }

    /**
     * Limpiar intentos antiguos
     */
    public static function cleanup(int $days = 30): int
    {
        return self::where('created_at', '<', now()->subDays($days))->delete();
    }
}