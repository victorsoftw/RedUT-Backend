<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivity extends Model
{
    protected $table = 'activity_logs';
    public $timestamps = false;
    protected $fillable = ['user_id', 'tipo', 'descripcion', 'modelo', 'modelo_id', 'ip_address', 'user_agent', 'created_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
