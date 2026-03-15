<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hashtag extends Model
{
    protected $table = 'hashtags';
    
    protected $fillable = [
        'nombre', 
    ];
    
    /**
     * Posts que usan este hashtag
     */
    public function posts()
    {
        return $this->belongsToMany(Post::class, 'post_hashtag');
    }
}