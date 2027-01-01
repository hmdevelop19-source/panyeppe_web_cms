<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use SoftDeletes;

    /** Dipakai langsung oleh halaman /profil, jadi alamatnya tidak boleh berubah. */
    public const CORE_SLUGS = ['sejarah', 'visi-misi', 'misi-strategis'];

    public static function pathFor(string $slug): string
    {
        return "/profil/{$slug}";
    }

    public function hasLockedSlug(): bool
    {
        return in_array($this->getOriginal('slug'), self::CORE_SLUGS, true);
    }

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
                $page->slug = $page->hasLockedSlug()
                    ? $page->getOriginal('slug')
                    : static::generateUniqueSlug($page->title, $page->id);
            }
        });

        // Menu navigasi mengikuti laman saat alamatnya berubah
        static::updated(function ($page) {
            if ($page->wasChanged('slug')) {
                Menu::forPageSlug($page->getOriginal('slug'))->update(['url' => static::pathFor($page->slug)]);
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
