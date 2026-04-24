<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSanction extends Model
{
    protected $fillable = [
        'user_id',
        'sanctioned_by',
        'tipo',
        'razon',
        'fecha_inicio',
        'fecha_fin',
        'activa',
        'reactivada_por',
        'reactivada_at',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'activa' => 'boolean',
        'reactivada_at' => 'datetime',
    ];

    /**
     * Usuario sancionado
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Admin que aplicó la sanción
     */
    public function sanctionedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sanctioned_by');
    }

    /**
     * Admin que reactivó
     */
    public function reactivatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reactivada_por');
    }

    /**
     * Scope: Solo sanciones activas
     */
    public function scopeActive($query)
    {
        return $query->where('activa', true);
    }

    /**
     * Scope: Solo suspensiones temporales
     */
    public function scopeTemporary($query)
    {
        return $query->where('tipo', 'suspension_temporal');
    }

    /**
     * Scope: Solo suspensiones permanentes
     */
    public function scopePermanent($query)
    {
        return $query->where('tipo', 'suspension_permanente');
    }

    /**
     * Scope: Solo advertencias
     */
    public function scopeWarnings($query)
    {
        return $query->where('tipo', 'advertencia');
    }

    /**
     * Verificar si la sanción ha expirado
     */
    public function hasExpired(): bool
    {
        if ($this->tipo !== 'suspension_temporal' || !$this->fecha_fin) {
            return false;
        }

        return now()->greaterThan($this->fecha_fin);
    }
}