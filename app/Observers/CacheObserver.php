<?php

namespace App\Observers;

use Illuminate\Support\Facades\Cache;

class CacheObserver
{
    /**
     * Handle events that should clear the cache.
     */
    public function handle(): void
    {
        // Clear main home data
        Cache::forget('home_data');
        Cache::forget('site_menus');
        Cache::forget('site_settings');
        Cache::forget('site_home_data');
        Cache::forget('site_facilities');

        // Increment versions for dynamic lists
        foreach (['posts', 'agendas', 'announcements'] as $list) {
            // increment() tidak berefek pada key yang belum ada (cache database),
            // jadi versi awal harus dibuat dulu. Nilai 1 sama dengan default pembaca.
            Cache::add("cache_v_{$list}", 1);
            Cache::increment("cache_v_{$list}");
        }

        // Log for debugging
        // \Log::info('Cache automatically cleared by Observer');
    }

    public function saved($model): void
    {
        $this->handle();
    }

    public function deleted($model): void
    {
        $this->handle();
    }

    public function restored($model): void
    {
        $this->handle();
    }
}
