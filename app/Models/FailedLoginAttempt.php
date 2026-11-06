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
        // En la universidad cientos de estudiantes salen por la MISMA IP pública (WiFi
        // del campus). Con 5 intentos se bloqueaba a todo el campus por un error de
        // dedo de unos cuantos. El bloqueo de IP queda para ataques masivos; los
        // intentos contra una cuenta se frenan con tooManyAttemptsFor().
        return self::recentAttemptsByIp($ip, 10) >= self::IP_BLOCK_THRESHOLD;
    }

    public const IP_BLOCK_THRESHOLD  = 30; // fallos desde una IP en 10 min → bloqueo de IP 1 h
    public const ACCOUNT_THRESHOLD   = 5;  // fallos contra una cuenta desde una IP en 10 min

    /**
     * Intentos fallidos recientes contra una cuenta desde una IP.
     */
    public static function tooManyAttemptsFor(string $email, string $ip, int $minutes = 10): bool
    {
        return self::where('email', $email)
            ->where('ip_address', $ip)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->count() >= self::ACCOUNT_THRESHOLD;
    }

    /**
     * Limpiar intentos antiguos
     */
    public static function cleanup(int $days = 30): int
    {
        return self::where('created_at', '<', now()->subDays($days))->delete();
    }
}