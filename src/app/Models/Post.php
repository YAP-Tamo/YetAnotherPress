<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'type',
        'source_lang',
        'title',
        'slug',
        'excerpt',
        'content_md',
        'content_html',
        'featured_image',
        'status',
        'published_at',
        'meta_title',
        'meta_description',
        'allow_comments',
        'disable_ads',
        'is_pinned',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'allow_comments' => 'boolean',
            'disable_ads' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function revisions()
    {
        return $this->hasMany(PostRevision::class)->latest('created_at');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function approvedComments()
    {
        return $this->hasMany(Comment::class)->where('status', 'approved')->oldest();
    }

    public function translations()
    {
        return $this->hasMany(PostTranslation::class);
    }

    public function translationFor(string $lang): ?PostTranslation
    {
        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('lang', $lang);
        }
        return $this->translations()->where('lang', $lang)->first();
    }

    /**
     * Overlay translated fields in memory for public display without mutating DB.
     */
    public function localizeFor(string $lang): self
    {
        $source = $this->source_lang ?: 'ja';
        if ($lang === $source) {
            $this->setAttribute('_is_translated', false);
            $this->setAttribute('_display_lang', $source);
            return $this;
        }

        $tr = $this->translationFor($lang);
        if ($tr) {
            $this->title = $tr->title;
            $this->excerpt = $tr->excerpt;
            $this->content_md = $tr->content_md;
            $this->content_html = $tr->content_html;
            $this->meta_title = $tr->meta_title;
            $this->meta_description = $tr->meta_description;
            $this->setAttribute('_is_translated', true);
            $this->setAttribute('_display_lang', $lang);
        } else {
            $this->setAttribute('_is_translated', false);
            $this->setAttribute('_display_lang', $source);
        }

        return $this;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeArticles(Builder $query): Builder
    {
        return $query->where('type', 'post');
    }

    public function scopePages(Builder $query): Builder
    {
        return $query->where('type', 'page');
    }

    public function sourceHash(): string
    {
        return hash('sha256', $this->title . "\n" . $this->content_md);
    }
}
