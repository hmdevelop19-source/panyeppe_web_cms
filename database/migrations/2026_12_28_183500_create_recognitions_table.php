<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recognitions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('logo_path')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('link_url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('recognitions')->insert([
            [
                'title' => 'Pesantren & Madin Resmi',
                'subtitle' => 'Kementerian Agama RI',
                'logo_path' => null,
                'image_id' => null,
                'link_url' => '/profil',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Terakreditasi A',
                'subtitle' => 'BAN-S/M Nasional',
                'logo_path' => null,
                'image_id' => null,
                'link_url' => '/profil',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Sanad Turats Mu’tabarah',
                'subtitle' => 'Kurikulum Kitab Kuning',
                'logo_path' => null,
                'image_id' => null,
                'link_url' => '/profil/visi-misi',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Jaringan Alumni Global',
                'subtitle' => 'Nusantara & Timur Tengah',
                'logo_path' => null,
                'image_id' => null,
                'link_url' => '/silsilah-pengasuh',
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('recognitions');
    }
};
