<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Setting;
use App\Models\PortalApp;
use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder ini menimpa isi website dan mengembalikan password admin ke bawaan.
        if (app()->isProduction()) {
            $this->command?->error('Seeder tidak boleh dijalankan di server produksi.');

            return;
        }

        // Akun Admin Default (Login: admin@madrasah.sch.id | Pass: admin123)
        User::updateOrCreate(
            ['email' => 'admin@madrasah.sch.id'],
            [
                'name' => 'Administrator Madrasah',
                'password' => Hash::make('admin123'),
            ]
        );

        // Pengaturan Web & Tema Default
        $settings = [
            'school_name'    => 'MAS Mambaul Ulum',
            'tagline'        => 'Mencetak Generasi Islami, Berprestasi, dan Melek Teknologi',
            'default_theme'  => 'emerald',
            'address'        => 'Jl. Raya Margoyoso, Lampung',
            'phone'          => '6281234567890',
            'email'          => 'info@madrasah.sch.id',
            'stat_students'  => '255',
            'stat_teachers'  => '28',
            'stat_accred'    => 'A',
            'stat_ekskul'    => '12',
            'vision'         => 'Terwujudnya madrasah unggul dalam iman, ilmu, amal, dan teknologi informasi.',
            'mission'        => "Menyelenggarakan pendidikan berbasis akhlakul karimah.\nMengembangkan pembelajaran berbasis digital dan literasi.\nMeningkatkan prestasi akademik dan non-akademik siswa.",
            'history'        => 'Didirikan sebagai wujud kepedulian terhadap pendidikan Islam yang berkualitas, madrasah ini terus berkembang dari masa ke masa hingga kini mengintegrasikan seluruh layanan akademik berbasis digital.',
            'maps_embed'     => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3972.0!2d105.0!3d-5.0!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2z!5e0!3m2!1sid!2sid!4v1700000000000',
        ];

        foreach ($settings as $key => $val) {
            Setting::setVal($key, $val);
        }

        // Portal Aplikasi Terpadu
        $apps = [
            ['name' => 'CBT Ujian Online', 'description' => 'Platform ujian berbasis komputer & Exam Browser siswa.', 'url' => '#', 'icon' => 'fa-solid fa-laptop-file', 'badge' => 'Aktif', 'order' => 1],
            ['name' => 'Portal PKKM', 'description' => 'Manajemen dokumen Penilaian Kinerja Kepala Madrasah.', 'url' => '#', 'icon' => 'fa-solid fa-folder-tree', 'badge' => 'Aktif', 'order' => 2],
            ['name' => 'E-Arsip Digital', 'description' => 'Penyimpanan arsip surat, kurikulum, dan administrasi.', 'url' => '#', 'icon' => 'fa-solid fa-box-archive', 'badge' => 'Aktif', 'order' => 3],
            ['name' => 'Absensi Wajah', 'description' => 'Presensi harian siswa berbasis pengenalan wajah.', 'url' => '#', 'icon' => 'fa-solid fa-face-viewfinder', 'badge' => 'Aktif', 'order' => 4],
            ['name' => 'Rapor Digital (RDM)', 'description' => 'Akses pengolahan nilai dan rapor digital madrasah.', 'url' => '#', 'icon' => 'fa-solid fa-award', 'badge' => 'Aktif', 'order' => 5],
            ['name' => 'Perpustakaan Digital', 'description' => 'Katalog buku dan bahan bacaan daring siswa.', 'url' => '#', 'icon' => 'fa-solid fa-book-open-reader', 'badge' => 'Aktif', 'order' => 6],
        ];

        foreach ($apps as $app) {
            PortalApp::updateOrCreate(['name' => $app['name']], $app);
        }

        // Contoh Berita Awal
        Post::updateOrCreate(
            ['slug' => 'peluncuran-website-resmi-dan-portal-digital-madrasah'],
            [
                'title' => 'Peluncuran Website Resmi dan Portal Digital Madrasah',
                'category' => 'Pengumuman',
                'content' => 'Alhamdulillah, website resmi madrasah kini hadir dengan wajah baru yang lebih modern dan terintegrasi langsung dengan berbagai layanan digital seperti CBT, PKKM, E-Arsip, dan Absensi Wajah.',
                'is_published' => true,
            ]
        );
    }
}