<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'tipo',
        'titulo',    // Título (para notificaciones masivas y de sistema)
        'mensaje',
        'leida',
        'related_type',
        'related_id',
        'data',
    ];

protected $casts = [
    'leida' => 'boolean',
    'data' => 'array',
];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes de utilidad
    public function scopeUnread($query)
    {
        return $query->where('leida', false);
    }

    
}
