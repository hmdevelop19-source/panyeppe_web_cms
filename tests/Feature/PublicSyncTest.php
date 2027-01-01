<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Banner;
use App\Models\Facility;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Perubahan dari panel super admin harus langsung terlihat di API publik. */
class PublicSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'database']); // sama dengan lingkungan sebenarnya
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }

    public function test_new_content_appears_in_cached_lists(): void
    {
        $seo = ['meta_title' => 'Judul SEO', 'meta_description' => 'Deskripsi SEO'];
        $cases = [
            'posts' => ['/api/posts', []],
            'agendas' => ['/api/agendas', ['event_date' => '2030-01-01']],
            'announcements' => ['/api/announcements', []],
        ];

        foreach ($cases as $list => [$url, $extra]) {
            foreach ([1, 2] as $n) {
                $this->getJson("/api/public/{$list}")->assertOk()->assertJsonCount($n - 1, 'data');
                $this->postJson($url, ['title' => "T{$n}", 'content' => 'isi', 'status' => 'published'] + $extra + $seo)->assertSuccessful();
                $this->getJson("/api/public/{$list}")->assertJsonCount($n, 'data')->assertJsonFragment($seo);
            }
        }
    }

    public function test_home_hides_inactive_banners_and_keeps_todays_agenda(): void
    {
        Banner::create(['title' => 'Aktif', 'image_path' => 'a.jpg', 'is_active' => true]);
        Banner::create(['title' => 'Nonaktif', 'image_path' => 'b.jpg', 'is_active' => false]);
        Agenda::create(['title' => 'Hari ini', 'content' => 'x', 'event_date' => now('Asia/Jakarta')->toDateString(), 'status' => 'published']);

        $this->getJson('/api/public/home')->assertOk()
            ->assertJsonCount(1, 'banners')->assertJsonPath('banners.0.title', 'Aktif')
            ->assertJsonCount(1, 'agendas');
    }

    public function test_gallery_and_facility_changes_reach_public_site(): void
    {
        $media = Media::create(['file_name' => 'a.jpg', 'file_path' => 'storage/uploads/a.jpg', 'file_type' => 'image/jpeg', 'file_size' => 1]);
        $facility = Facility::create(['title' => 'Masjid', 'is_active' => true, 'image_id' => $media->id]);

        $this->getJson('/api/public/home')->assertJsonCount(0, 'gallery');
        $this->postJson('/api/media/bulk-update', ['ids' => [$media->id], 'show_in_gallery' => true])->assertOk();
        $this->getJson('/api/public/home')->assertJsonCount(1, 'gallery');

        $this->getJson('/api/public/facilities')->assertJsonCount(1);
        $this->deleteJson("/api/media/{$media->id}")->assertStatus(400);
        $this->putJson("/api/facilities/{$facility->id}", ['is_active' => false])->assertOk();
        $this->getJson('/api/public/facilities')->assertJsonCount(0);
    }
}
