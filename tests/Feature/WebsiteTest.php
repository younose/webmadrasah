<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_dan_berita_bisa_dibuka(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()->assertSee('Portal Aplikasi Madrasah');
        $this->get('/berita/peluncuran-website-resmi-dan-portal-digital-madrasah')->assertOk();
        $this->get('/berita/tidak-ada')->assertNotFound();
    }

    public function test_beranda_tetap_terbuka_saat_database_kosong(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_panel_admin_wajib_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');

        $this->actingAs(User::factory()->create());

        foreach (['settings', 'apps', 'posts', 'galleries'] as $tab) {
            $this->get('/admin?tab='.$tab)->assertOk();
        }
    }

    public function test_percobaan_login_dibatasi(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'a@b.id', 'password' => 'salah'])->assertRedirect();
        }

        $this->post('/login', ['email' => 'a@b.id', 'password' => 'salah'])->assertTooManyRequests();
    }

    public function test_judul_galeri_dengan_tanda_petik_tidak_merusak_halaman(): void
    {
        Gallery::create(['title' => "Peringatan Isra' Mi'raj", 'category' => 'Kegiatan', 'image' => 'galleries/a.jpg']);

        $this->get('/')->assertOk()
            ->assertSee('openLightbox(this.dataset.src, this.dataset.title)', false)
            ->assertSee('data-title="Peringatan Isra&#039; Mi&#039;raj"', false);
    }

    public function test_akun_admin_bisa_diganti_lewat_perintah(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('admin:akun')
            ->expectsQuestion('Email admin', 'baru@mamu.sch.id')
            ->expectsQuestion('Password baru (minimal 12 karakter, tidak tampil saat diketik)', 'sandi-panjang-123')
            ->expectsQuestion('Ulangi password baru', 'sandi-panjang-123')
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->post('/login', ['email' => 'baru@mamu.sch.id', 'password' => 'sandi-panjang-123'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }
}
