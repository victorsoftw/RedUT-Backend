<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MassNotification extends Model
{
    protected $fillable = [
        'sent_by',
        'titulo',
        'mensaje',
        'tipo',
        'destinatarios',
        'carrera_id',
        'direccion_id',
        'user_id',
        'total_destinatarios',
        'total_enviadas',
        'total_leidas',
        'estado',
        'enviado_at',
    ];

    protected $casts = [
        'enviado_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * Superadmin que envió
     */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * Carrera (si aplica)
     */
    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    /**
     * Dirección académica (si aplica)
     */
    public function direccion(): BelongsTo
    {
        return $this->belongsTo(DireccionAcademica::class, 'direccion_id');
    }

    /**
     * Usuario específico (si aplica)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope: Solo completadas
     */
    public function scopeCompleted($query)
    {
        return $query->where('estado', 'completado');
    }

    /**
     * Scope: Solo pendientes
     */
    public function scopePending($query)
    {
        return $query->where('estado', 'pendiente');
    }

    /**
     * Calcular tasa de lectura
     */
    public function getTasaLecturaAttribute(): float
    {
        if ($this->total_enviadas == 0) {
            return 0;
        }
        
        return round(($this->total_leidas / $this->total_enviadas) * 100, 2);
    }
}