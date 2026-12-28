<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use SoftDeletes;

    protected static function booted()
    {
        static::creating(function ($page) {
            if (! $page->slug) {
                $page->slug = static::generateUniqueSlug($page->title);
            } else {
                $page->slug = static::generateUniqueSlug($page->slug);
            }
        });

        static::updating(function ($page) {
            if (! $page->slug) {
                $page->slug = static::generateUniqueSlug($page->title, $page->id);
            }
        });
    }

    public static function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'laman';
        $slug = $base;
        $counter = 2;

        while (
            static::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    protected $fillable = [
        'title',
        'slug',
        'meta_title',
        'meta_description',
        'content',
        'image',
        'image_id',
        'status',
    ];

    public function imageRelation(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }
}
