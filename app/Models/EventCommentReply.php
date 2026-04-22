<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventCommentReply extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'event_comment_replies';
    protected $fillable = ['comment_id', 'user_id', 'contenido'];

    // Relaciones
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
