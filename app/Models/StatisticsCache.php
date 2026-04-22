<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StatisticsCache extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'statistics_cache';
    protected $fillable = ['user_id', 'universidad_id', 'tipo_estadistica', 'periodo', 'datos', 'expires_at'];

    // Relaciones
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
