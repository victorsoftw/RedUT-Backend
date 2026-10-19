<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SanctionAppeal extends Model
{
    protected $fillable = [
        'sanction_id',
        'user_id',
        'razon',
        'evidencia_url',
        'status',
        'admin_comment',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    /**
     * Sanción a la que pertenece esta apelación
     */
    public function sanction(): BelongsTo
    {
        return $this->belongsTo(UserSanction::class, 'sanction_id');
    }

    /**
     * Estudiante que envió la apelación
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Admin que revisó la apelación
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
