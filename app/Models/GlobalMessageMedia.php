<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalMessageMedia extends Model
{
    protected $table = 'global_message_media';

    protected $fillable = [
        'global_message_id',
        'tipo',
        'media_url',
        'tamano_mb',
        'duracion_segundos',
    ];

    protected $casts = [
        'tamano_mb' => 'decimal:2',
        'duracion_segundos' => 'integer',
    ];

    /**
     * Mensaje al que pertenece
     */
    public function message()
    {
        return $this->belongsTo(GlobalMessage::class, 'global_message_id');
    }
}