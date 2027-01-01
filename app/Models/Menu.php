<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'label',
        'url',
        'order',
        'is_active',
        'parent_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Menu $menu) {
            $url = trim($menu->url);
            $menu->url = strlen($url) > 1 ? rtrim($url, '/') : $url;

            // Menu baru atau yang pindah induk ditaruh di urutan terakhir
            if ((! $menu->exists || $menu->isDirty('parent_id')) && ! $menu->isDirty('order')) {
                $menu->order = (int) static::where('parent_id', $menu->parent_id)->max('order') + 1;
            }
        });
    }

    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('order');
    }

    /** Menu yang menuju laman statis dengan slug tertentu. */
    public function scopeForPageSlug(Builder $query, string|array $slugs): void
    {
        $query->whereIn('url', array_map(Page::pathFor(...), (array) $slugs));
    }

    /** Slug laman statis yang dituju menu ini, atau null bila bukan tautan laman. */
    public function pageSlug(): ?string
    {
        return preg_match('#^/profil/([^/?\#]+)$#', $this->url, $m) ? $m[1] : null;
    }

    /**
     * Menambahkan atribut `page` ({id, status}) pada menu beserta submenunya.
     * Status: published, draft, trashed, atau missing. Null bila bukan tautan laman.
     */
    public static function attachPages(Collection $menus): Collection
    {
        $all = $menus->concat($menus->flatMap->children);
        $pages = Page::withTrashed()
            ->whereIn('slug', $all->map->pageSlug()->filter()->unique())
            ->get(['id', 'slug', 'status', 'deleted_at'])
            ->keyBy('slug');

        foreach ($all as $menu) {
            $slug = $menu->pageSlug();
            $page = $slug ? $pages->get($slug) : null;
            $menu->setAttribute('page', $slug ? [
                'id' => $page?->id,
                'status' => match (true) {
                    ! $page => 'missing',
                    $page->trashed() => 'trashed',
                    default => $page->status,
                },
            ] : null);
        }

        return $menus;
    }

    /** Situs publik hanya menampilkan dua tingkat menu. */
    public function ensureValidParent(?int $parentId): void
    {
        if (! $parentId) {
            return;
        }

        $message = match (true) {
            $parentId === $this->id => 'Menu tidak bisa menjadi induk dirinya sendiri.',
            static::whereKey($parentId)->whereNotNull('parent_id')->exists() => 'Menu induk harus menu utama, bukan submenu.',
            $this->exists && $this->children()->exists() => 'Menu ini punya submenu, jadi harus tetap menjadi menu utama.',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['parent_id' => $message]);
        }
    }
}
