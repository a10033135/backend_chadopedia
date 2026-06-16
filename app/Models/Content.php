<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Content extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'title',
        'description',
        'slug',
        'reading_kana',
        'reading_romaji',
        'meta_title',
        'meta_description',
        'is_indexable',
        'canonical_url',
        'status',
        'published_at',
        'has_image',
        'is_enabled',
    ];

    protected $casts = [
        'is_indexable' => 'boolean',
        'has_image' => 'boolean',
        'is_enabled' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Content $content) {
            if (empty($content->id)) {
                $content->id = (string) Str::random(20);
            }
        });

        static::saving(function (Content $content) {
            if ($content->status === 'published' && empty($content->published_at)) {
                $content->published_at = now();
            }
        });
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'content_categories', 'content_id', 'category_id');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_contents', 'content_id', 'article_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }
}
