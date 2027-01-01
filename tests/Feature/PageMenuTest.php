<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Laman Statis dan Manajemen Navigasi harus selalu selaras. */
class PageMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']), 'sanctum');
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['title' => 'Tata Tertib', 'content' => '<p>isi</p>', 'status' => 'published'];
    }

    public function test_page_form_controls_navigation(): void
    {
        $parent = Menu::create(['label' => 'Profil', 'url' => '/profil']);
        $id = $this->postJson('/api/pages', $this->payload(['slug' => 'Tata Tertib-', 'menu' => ['show' => true, 'label' => '', 'parent_id' => $parent->id]]))
            ->assertCreated()->assertJsonPath('data.slug', 'tata-tertib')->assertJsonPath('data.menu.label', 'Tata Tertib')->json('data.id');
        $this->getJson('/api/public/menus')->assertJsonPath('0.children.0.url', '/profil/tata-tertib');

        $this->getJson('/api/pages')->assertOk()->assertJsonPath('data.0.menu.parent.label', 'Profil');

        // Ganti alamat: menu ikut berubah walau form tidak mengirim data menu
        $this->putJson("/api/pages/{$id}", $this->payload(['slug' => 'aturan']))->assertOk()->assertJsonPath('data.menu.url', '/profil/aturan');
        $this->getJson('/api/public/pages/aturan')->assertOk();

        // Draf, sampah, dan pemulihan
        $this->putJson("/api/pages/{$id}", $this->payload(['status' => 'draft']))->assertOk();
        $this->getJson('/api/public/menus')->assertJsonCount(0, '0.children');
        $this->getJson('/api/menus')->assertJsonPath('0.children.0.page.status', 'draft');
        $this->putJson("/api/pages/{$id}", $this->payload())->assertOk();
        $this->deleteJson("/api/pages/{$id}")->assertOk();
        $this->getJson('/api/public/menus')->assertJsonCount(0, '0.children');
        $this->postJson("/api/pages/{$id}/restore")->assertOk();
        $this->getJson('/api/public/menus')->assertJsonCount(1, '0.children');

        // Disembunyikan lalu ditampilkan lagi tanpa membuat menu ganda
        $this->putJson("/api/pages/{$id}", $this->payload(['menu' => ['show' => false]]))->assertOk()->assertJsonPath('data.menu.is_active', false);
        $this->putJson("/api/pages/{$id}", $this->payload(['menu' => ['show' => true, 'label' => 'Aturan', 'parent_id' => null]]))->assertOk();
        $this->assertSame(2, Menu::count());
        $this->getJson('/api/public/menus')->assertJsonCount(2)->assertJsonPath('1.label', 'Aturan');
    }

    public function test_dead_parent_link_points_to_first_live_child(): void
    {
        $menu = Menu::create(['label' => 'A', 'url' => '/profil/tidak-ada/']);
        $this->getJson('/api/menus')->assertJsonPath('0.page.status', 'missing');
        $this->getJson('/api/public/menus')->assertJsonCount(0);

        Menu::create(['label' => 'B', 'url' => '/berita', 'parent_id' => $menu->id]);
        $this->getJson('/api/public/menus')->assertJsonPath('0.url', '/berita');
    }

    public function test_invalid_parents_and_slugs_are_rejected(): void
    {
        $a = Menu::create(['label' => 'A', 'url' => '/a']);
        $b = Menu::create(['label' => 'B', 'url' => '/b', 'parent_id' => $a->id]);
        $this->putJson("/api/menus/{$a->id}", ['parent_id' => $a->id])->assertUnprocessable();
        $this->postJson('/api/menus', ['label' => 'C', 'url' => '/c', 'parent_id' => $b->id])->assertUnprocessable();

        // Gagal di menu berarti laman juga tidak tersimpan
        $this->postJson('/api/pages', $this->payload(['menu' => ['show' => true, 'parent_id' => $b->id]]))->assertUnprocessable();
        $this->assertSame(0, Page::count());

        $core = Page::create($this->payload(['slug' => 'sejarah']));
        $other = Page::create($this->payload());
        $this->putJson("/api/pages/{$core->id}", $this->payload(['slug' => 'lain']))->assertUnprocessable();
        $this->putJson("/api/pages/{$core->id}", $this->payload(['slug' => '']))->assertOk()->assertJsonPath('data.slug', 'sejarah');
        $this->putJson("/api/pages/{$other->id}", $this->payload(['slug' => 'sejarah']))->assertUnprocessable();
    }

    public function test_menu_placement_needs_menu_permission(): void
    {
        Permission::updateOrCreate(['role' => 'editor', 'menu' => 'pages'], ['can_access' => true]);
        $this->actingAs(User::factory()->create(['role' => 'editor', 'status' => 'active']), 'sanctum');
        $this->postJson('/api/pages', $this->payload(['menu' => ['show' => true]]))->assertForbidden();
        $this->postJson('/api/pages', $this->payload())->assertCreated();
    }

    public function test_header_image_url_is_not_doubled(): void
    {
        $media = Media::create(['file_name' => 'a.jpg', 'file_path' => 'storage/uploads/a.jpg', 'file_type' => 'image/jpeg', 'file_size' => 1]);
        Page::create($this->payload(['image_id' => $media->id]));
        $this->getJson('/api/public/pages/tata-tertib')->assertJsonPath('image_url', url('storage/uploads/a.jpg'));
    }
}
