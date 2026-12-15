<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pengaturan Web & Tema (Profil, Sejarah, Warna Default, Statistik)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        // 2. Portal Aplikasi Terpadu (CBT, PKKM, E-Arsip, Absensi, RDM, dll.)
        Schema::create('portal_apps', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('url');
            $table->string('icon')->default('fa-solid fa-globe');
            $table->string('badge')->default('Aktif');
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Berita & Pengumuman
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('Berita');
            $table->string('image')->nullable();
            $table->longText('content');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // 4. Katalog / Galeri Foto
        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->default('Kegiatan');
            $table->string('image');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galleries');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('portal_apps');
        Schema::dropIfExists('settings');
    }
};