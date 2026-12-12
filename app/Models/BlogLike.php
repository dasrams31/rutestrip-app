<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A like on a blog article: from a user, or from an anonymous visitor (rs_vid cookie). */
class BlogLike extends Model
{
    protected $fillable = ['blog_post_id', 'user_id', 'visitor_id'];
}
