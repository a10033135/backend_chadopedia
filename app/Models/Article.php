<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'kind',
        'visibility',
        'meta_title',
        'meta_description',
        'is_indexable',
        'canonical_url',
        'reading_time',
        'author',
        'status',
        'published_at',
    ];

    protected $casts = [
        'is_indexable' => 'boolean',
        'reading_time' => 'integer',
        'published_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Article $article) {
            if ($article->status === 'published' && empty($article->published_at)) {
                $article->published_at = now();
            }
        });
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'article_contents', 'article_id', 'content_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }
}
