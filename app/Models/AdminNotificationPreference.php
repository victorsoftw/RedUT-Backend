<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'nueva_cuenta_admin',
        'desactivacion_cuenta',
        'logins_fallidos',
        'ip_bloqueada',
        'reporte_urgente',
        'suspension_permanente',
        'error_critico',
        'almacenamiento_critico',
        'notificar_en_app',
        'notificar_por_email',
    ];

    protected $casts = [
        'nueva_cuenta_admin' => 'boolean',
        'desactivacion_cuenta' => 'boolean',
        'logins_fallidos' => 'boolean',
        'ip_bloqueada' => 'boolean',
        'reporte_urgente' => 'boolean',
        'suspension_permanente' => 'boolean',
        'error_critico' => 'boolean',
        'almacenamiento_critico' => 'boolean',
        'notificar_en_app' => 'boolean',
        'notificar_por_email' => 'boolean',
    ];

    /**
     * Usuario (superadmin o admin)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Obtener o crear preferencias por defecto
     */
    public static function getOrCreate(int $userId): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            [
                'nueva_cuenta_admin' => true,
                'desactivacion_cuenta' => true,
                'logins_fallidos' => true,
                'ip_bloqueada' => true,
                'reporte_urgente' => true,
                'suspension_permanente' => true,
                'error_critico' => true,
                'almacenamiento_critico' => true,
                'notificar_en_app' => true,
                'notificar_por_email' => true,
            ]
        );
    }

    /**
     * Verificar si debe notificar por tipo
     */
    public function shouldNotify(string $tipo): bool
    {
        return $this->{$tipo} ?? false;
    }
}