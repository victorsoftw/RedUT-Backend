<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SentimentalStatus extends Model
{
    use HasFactory;

    protected $table = 'sentimental_statuses';

    protected $fillable = ['status'];

    public $timestamps = true;

    /**
     * Relación: Un estado sentimental puede ser usado por muchos perfiles
     */
    public function userProfiles()
    {
        return $this->hasMany(UserProfile::class, 'sentimental_status_id');
    }
}
