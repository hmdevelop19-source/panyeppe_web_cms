<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'active']);
    }

    private function setAccess(string $role, string $menu, bool $allowed): void
    {
        $this->actingAs($this->user('admin'), 'sanctum')
            ->postJson('/api/permissions', ['role' => $role, 'menu' => $menu, 'can_access' => $allowed])
            ->assertOk();
    }

    public static function modules(): array
    {
        return [
            ['posts', '/api/posts'], ['pengumumans', '/api/announcements'], ['agendas', '/api/agendas'],
            ['pages', '/api/pages'], ['leaders', '/api/leaders'], ['testimonials', '/api/testimonials'],
            ['facilities', '/api/facilities'], ['recognitions', '/api/recognitions'], ['videos', '/api/videos'],
            ['hero', '/api/banners'], ['menus', '/api/menus'], ['contact-messages', '/api/contact-messages'],
        ];
    }

    #[DataProvider('modules')]
    public function test_super_admin_toggle_controls_module_api(string $menu, string $url): void
    {
        $editor = $this->user('editor');

        $this->setAccess('editor', $menu, false);
        $this->actingAs($editor, 'sanctum')->getJson($url)->assertForbidden();

        $this->setAccess('editor', $menu, true);
        $this->actingAs($editor, 'sanctum')->getJson($url)->assertOk();

        $this->actingAs($this->user('admin'), 'sanctum')->getJson($url)->assertOk();
    }

    public function test_default_matrix_is_seeded(): void
    {
        $this->assertTrue(Permission::allows($this->user('editor'), 'leaders'));
        $this->assertTrue(Permission::allows($this->user('author'), 'posts'));
        $this->assertFalse(Permission::allows($this->user('author'), 'contact-messages'));
    }

    public function test_system_modules_stay_admin_only(): void
    {
        $this->actingAs($this->user('admin'), 'sanctum')
            ->postJson('/api/permissions', ['role' => 'editor', 'menu' => 'users', 'can_access' => true])
            ->assertUnprocessable();

        $this->actingAs($this->user('editor'), 'sanctum')->getJson('/api/users')->assertForbidden();
        $this->actingAs($this->user('editor'), 'sanctum')->getJson('/api/settings')->assertForbidden();
    }

    public function test_author_can_read_but_not_change_categories(): void
    {
        $author = $this->user('author');
        $this->actingAs($author, 'sanctum')->getJson('/api/categories')->assertOk();
        $this->actingAs($author, 'sanctum')->postJson('/api/categories', ['name' => 'X'])->assertForbidden();
    }

    public function test_author_cannot_delete_or_restore_others_posts(): void
    {
        $post = Post::create(['user_id' => $this->user('admin')->id, 'title' => 'A', 'content' => 'x', 'status' => 'draft']);
        $author = $this->user('author');

        $this->actingAs($author, 'sanctum')->deleteJson("/api/posts/{$post->id}")->assertForbidden();
        $post->delete();
        $this->actingAs($author, 'sanctum')->postJson("/api/posts/{$post->id}/restore")->assertForbidden();
        $this->actingAs($author, 'sanctum')->deleteJson("/api/posts/{$post->id}/force")->assertForbidden();
    }

    public function test_deactivated_account_loses_its_session(): void
    {
        $editor = $this->user('editor');
        $token = $editor->createToken('t')->plainTextToken;

        $this->actingAs($this->user('admin'), 'sanctum')->putJson("/api/users/{$editor->id}", [
            'name' => $editor->name, 'email' => $editor->email, 'role' => 'editor', 'status' => 'inactive',
        ])->assertOk();
        $this->assertSame(0, $editor->tokens()->count());

        $this->actingAs($editor->fresh(), 'sanctum')->getJson('/api/posts')->assertUnauthorized();
        $this->assertNotEmpty($token);
    }

    public function test_admin_cannot_demote_self(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin, 'sanctum')->putJson("/api/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'editor', 'status' => 'active',
        ])->assertUnprocessable();
    }
}
