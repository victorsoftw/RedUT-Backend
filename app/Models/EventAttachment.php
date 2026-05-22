<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventAttachment extends Model
{
    use HasFactory;

    protected $table = 'event_attachments';
    protected $fillable = ['event_id', 'archivo_url', 'nombre_archivo', 'tipo_archivo', 'tamano_mb'];

    public function event() { return $this->belongsTo(Event::class, 'event_id'); }
}
