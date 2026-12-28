<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            // Using raw SQL because changing enum columns can be tricky with standard migrations
            DB::statement("ALTER TABLE posts MODIFY COLUMN status ENUM('published', 'draft', 'pending') NOT NULL DEFAULT 'draft'");
            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->enum('status', ['published', 'draft', 'pending'])->default('draft')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE posts MODIFY COLUMN status ENUM('published', 'draft') NOT NULL DEFAULT 'draft'");
            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->enum('status', ['published', 'draft'])->default('draft')->change();
        });
    }
};
