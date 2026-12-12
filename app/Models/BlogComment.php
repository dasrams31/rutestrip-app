<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A signed-in reader's comment under a blog article. */
class BlogComment extends Model
{
    public const MAX = 1000;

    protected $fillable = ['blog_post_id', 'user_id', 'body'];

    public function post()
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
