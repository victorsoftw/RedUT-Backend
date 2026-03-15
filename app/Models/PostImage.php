<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PostImage extends Model
{
    use SoftDeletes;

   protected $fillable = [
    'post_id',
    'imagen_url',
    'orden',
    ];

    protected $casts = [
        'orden' => 'integer',
    ];
    
    /**
     * Relación con Post
     */
    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}