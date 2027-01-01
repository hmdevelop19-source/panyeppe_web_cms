<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Modul yang sebelumnya tidak ada di matriks izin. */
    private array $newModules = [
        'categories', 'leaders', 'testimonials', 'facilities', 'recognitions', 'menus', 'contact-messages',
    ];

    private array $existingModules = ['posts', 'pengumumans', 'agendas', 'videos', 'media', 'pages', 'hero'];

    public function up(): void
    {
        // Matriks yang sudah pernah diatur admin tidak diubah; hanya modul baru yang ditambahkan.
        $modules = DB::table('permissions')->exists()
            ? $this->newModules
            : array_merge($this->existingModules, $this->newModules);

        foreach ($modules as $menu) {
            foreach (['editor', 'author'] as $role) {
                if (DB::table('permissions')->where(compact('role', 'menu'))->exists()) {
                    continue;
                }

                DB::table('permissions')->insert([
                    'role' => $role,
                    'menu' => $menu,
                    'can_access' => $role === 'editor' ? $menu !== 'menus' : in_array($menu, ['posts', 'media'], true),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('menu', $this->newModules)->delete();
    }
};
