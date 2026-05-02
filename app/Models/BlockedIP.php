<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedIp extends Model
{
    protected $fillable = [
        'ip_address',
        'blocked_by',
        'razon',
        'tipo',
        'origen',
        'blocked_at',
        'expires_at',
        'activo',
        'unblocked_by',
        'unblocked_at',
    ];

    protected $casts = [
        'blocked_at' => 'datetime',
        'expires_at' => 'datetime',
        'unblocked_at' => 'datetime',
        'activo' => 'boolean',
    ];

    /**
     * Admin que bloqueó
     */
    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /**
     * Admin que desbloqueó
     */
    public function unblockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unblocked_by');
    }

    /**
     * Verificar si una IP está bloqueada
     */
    public static function isBlocked(string $ip): bool
    {
        return self::where('ip_address', $ip)
            ->where('activo', true)
            ->where(function ($query) {
                $query->where('tipo', 'permanente')
                    ->orWhere(function ($q) {
                        $q->where('tipo', 'temporal')
                          ->where('expires_at', '>', now());
                    });
            })
            ->exists();
    }

    /**
     * Bloquear IP automáticamente (RF-367)
     */
    public static function autoBlock(string $ip, string $razon): void
    {
        self::create([
            'ip_address' => $ip,
            'blocked_by' => null, // Automático
            'razon' => $razon,
            'tipo' => 'temporal',
            'origen' => 'automatico',
            'blocked_at' => now(),
            'expires_at' => now()->addHour(), // 1 hora
            'activo' => true,
        ]);
    }

    /**
     * Desbloquear IP
     */
    public function unblock(): void
    {
        $this->update([
            'activo' => false,
            'unblocked_by' => auth()->id(),
            'unblocked_at' => now(),
        ]);
    }

    /**
     * Scope: Solo activos
     */
    public function scopeActive($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope: Solo automáticos
     */
    public function scopeAutomatic($query)
    {
        return $query->where('origen', 'automatico');
    }

    /**
     * Scope: Solo manuales
     */
    public function scopeManual($query)
    {
        return $query->where('origen', 'manual');
    }

    /**
     * Limpiar bloqueos temporales expirados
     */
    public static function cleanupExpired(): int
    {
        return self::where('tipo', 'temporal')
            ->where('activo', true)
            ->where('expires_at', '<', now())
            ->update(['activo' => false]);
    }
}