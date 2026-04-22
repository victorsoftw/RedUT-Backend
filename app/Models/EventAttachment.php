<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventAttachment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'event_attachments';
    protected $fillable = ['event_id', 'file_url', 'file_name', 'file_type', 'file_size'];

    // Relaciones
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
