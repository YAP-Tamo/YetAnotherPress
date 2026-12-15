<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTranslation extends Model
{
    protected $fillable = [
        'post_id',
        'lang',
        'title',
        'excerpt',
        'content_md',
        'content_html',
        'meta_title',
        'meta_description',
        'translated_by',
        'source_hash',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
