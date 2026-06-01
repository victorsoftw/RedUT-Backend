<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'events';
    protected $fillable = ['created_by', 'universidad_id', 'titulo', 'descripcion', 'lugar', 'fecha_inicio', 'fecha_fin', 'categoria', 'imagen_portada', 'visibilidad', 'publicado', 'fecha_publicacion', 'estado', 'vistas'];

    // Relaciones
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function comments() { return $this->hasMany(EventComment::class, 'event_id'); }
    public function reactions() { return $this->hasMany(EventReaction::class, 'event_id'); }
    public function images() { return $this->hasMany(EventImage::class, 'event_id')->orderBy('orden'); }
    public function attachments() { return $this->hasMany(EventAttachment::class, 'event_id'); }
}
