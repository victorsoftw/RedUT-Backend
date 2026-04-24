<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false; // Solo created_at

    protected $fillable = [
        'user_id',
        'tipo',
        'descripcion',
        'modelo',
        'modelo_id',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Usuario que realizó la acción
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Registrar una actividad
     */
    public static function log(
        string $tipo,
        string $descripcion,
        ?int $userId = null,
        ?string $modelo = null,
        ?int $modeloId = null
    ): void {
        self::create([
            'user_id' => $userId ?? auth()->id(),
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'modelo' => $modelo,
            'modelo_id' => $modeloId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Scope: Logs del usuario autenticado
     */
    public function scopeMyLogs($query)
    {
        return $query->where('user_id', auth()->id());
    }

    /**
     * Scope: Filtrar por tipo
     */
    public function scopeOfType($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Scope: Logs de moderación
     */
    public function scopeModerationLogs($query)
    {
        return $query->whereIn('tipo', [
            'post_eliminado',
            'post_ocultado',
            'post_restaurado',
            'comentario_eliminado',
            'mensaje_global_eliminado',
            'producto_eliminado',
            'usuario_suspendido',
            'usuario_reactivado',
            'reporte_resuelto',
            'reporte_rechazado',
        ]);
    }
}