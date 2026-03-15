<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Follower extends Model
{
    protected $table = 'followers';
    
    // CORRECCIÓN: Usar los mismos campos de la migración
    protected $fillable = [
        'follower_id',  // Quien sigue
        'followed_id',  // A quien siguen
    ];

    /**
     * El usuario que sigue (follower)
     */
    public function follower()
    {
        return $this->belongsTo(User::class, 'follower_id');
    }

    /**
     * El usuario que es seguido (followed)
     */
    public function followed()
    {
        return $this->belongsTo(User::class, 'followed_id');
    }
}