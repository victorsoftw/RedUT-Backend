<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Post;
use App\Models\Hashtag;

class PostHashtag extends Model
{
    protected $fillable = ['post_id', 'hashtag_id'];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
    public function hashtag()
    {
        return $this->belongsTo(Hashtag::class);
    }

}
