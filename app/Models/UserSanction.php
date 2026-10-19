<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserSanction extends Model
{
    protected $fillable = [
        'user_id',
        'sanctioned_by',
        'tipo',
        'razon',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'related_report_id',
        'revoked_by',
        'revoked_at',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'revoked_at' => 'datetime',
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
     * Admin que revocó la sanción
     */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * Apelaciones enviadas para esta sanción
     */
    public function appeals(): HasMany
    {
        return $this->hasMany(SanctionAppeal::class, 'sanction_id');
    }

    /**
     * Scope: Solo sanciones activas
     */
    public function scopeActive($query)
    {
        return $query->where('estado', 'activa');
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
