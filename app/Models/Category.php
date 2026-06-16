<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'parent_id',
        'title',
        'description',
        'slug',
        'meta_title',
        'meta_description',
        'has_image',
        'sort_order',
        'is_enabled',
    ];

    protected $casts = [
        'has_image' => 'boolean',
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Category $category) {
            if (empty($category->id)) {
                $category->id = (string) Str::random(20);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_categories', 'category_id', 'content_id');
    }
}
