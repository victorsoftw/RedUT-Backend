<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class News extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'news';
    protected $fillable = ['created_by', 'universidad_id', 'tipo', 'titulo', 'contenido', 'imagen_portada', 'publicado', 'fecha_publicacion', 'vistas'];

    // Relaciones
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function comments() { return $this->hasMany(NewsComment::class, 'news_id'); }
    public function reactions() { return $this->hasMany(NewsReaction::class, 'news_id'); }
    public function images() { return $this->hasMany(NewsImage::class, 'news_id')->orderBy('orden'); }
    public function attachments() { return $this->hasMany(NewsAttachment::class, 'news_id'); }
}
