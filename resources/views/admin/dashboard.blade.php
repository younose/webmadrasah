<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - {{ $settings['school_name'] ?? 'Madrasah' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased">

<div class="min-h-screen flex flex-col md:flex-row">
    <!-- Sidebar -->
    <aside class="w-full md:w-64 bg-emerald-900 text-white flex-shrink-0">
        <div class="p-5 border-b border-emerald-800 flex items-center justify-between">
            <div>
                <h1 class="font-bold text-lg leading-tight">{{ $settings['school_name'] ?? 'Panel Admin' }}</h1>
                <p class="text-xs text-emerald-300 mt-0.5">
                    {{ auth()->user()->name }} ({{ $isSuperAdmin ? 'Super Admin' : 'Staf' }})
                </p>
            </div>
        </div>

        <nav class="p-3 space-y-1 text-sm">
            @php
                $menus = [
                    'settings'         => ['label' => 'Profil & Pengaturan', 'icon' => 'fa-gear'],
                    'ppdb'             => ['label' => 'PPDB (Siswa Baru)', 'icon' => 'fa-user-plus'],
                    'graduation'       => ['label' => 'Kelulusan & SKL', 'icon' => 'fa-graduation-cap'],
                    'literacy'         => ['label' => 'Sudut Literasi', 'icon' => 'fa-book-open-reader'],
                    'students'         => ['label' => 'Peserta Didik', 'icon' => 'fa-user-graduate'],
                    'teachers'         => ['label' => 'Guru & Tendik', 'icon' => 'fa-chalkboard-user'],
                    'accreditation'    => ['label' => 'Sertifikat Akreditasi', 'icon' => 'fa-award'],
                    'extracurriculars' => ['label' => 'Ekstrakurikuler', 'icon' => 'fa-futbol'],
                    'apps'             => ['label' => 'Portal Aplikasi', 'icon' => 'fa-grid-2'],
                    'posts'            => ['label' => 'Berita & Artikel', 'icon' => 'fa-newspaper'],
                    'galleries'        => ['label' => 'Galeri Foto', 'icon' => 'fa-images'],
                    'staff'            => ['label' => 'Kelola Akun Staf', 'icon' => 'fa-users-gear'],
                ];
            @endphp

            @foreach($menus as $key => $m)
                @if(in_array($key, $permissions))
                    <a href="{{ route('admin.dashboard', ['tab' => $key]) }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ $tab === $key ? 'bg-emerald-700 text-white font-semibold' : 'text-emerald-100 hover:bg-emerald-800' }}">
                        <i class="fa-solid {{ $m['icon'] }} w-5 text-center"></i>
                        <span>{{ $m['label'] }}</span>
                    </a>
                @endif
            @endforeach

                    <a href="{{ route('admin.agenda.index') }}"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-emerald-100 hover:bg-emerald-800/70 transition">
            <i class="fa-solid fa-calendar-days w-5 text-center"></i>
            <span>Agenda & Pengumuman</span>
        </a>


            <div class="pt-4 mt-4 border-t border-emerald-800 space-y-1">
                <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-emerald-200 hover:bg-emerald-800">
                    <i class="fa-solid fa-arrow-up-right-from-square w-5 text-center"></i>
                    <span>Lihat Website</span>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-red-300 hover:bg-red-900/40">
                        <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-4 md:p-8 overflow-x-hidden">
        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-800 flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-100 border border-red-300 text-red-800">
                <ul class="list-disc pl-5 text-sm">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($tab === 'settings' && in_array('settings', $permissions))
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h2 class="text-xl font-bold mb-6">Profil & Pengaturan Website</h2>
            <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Madrasah</label>
                        <input type="text" name="school_name" value="{{ $settings['school_name'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Tagline / Slogan</label>
                        <input type="text" name="tagline" value="{{ $settings['tagline'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Logo Madrasah (PNG/JPG)</label>
                        <input type="file" name="school_logo" accept="image/*" class="w-full border rounded-lg px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Foto Background Hero</label>
                        <input type="file" name="hero_bg" accept="image/*" class="w-full border rounded-lg px-3 py-1.5 text-sm">
                    </div>
                </div>

                <div class="grid md:grid-cols-3 gap-4 pt-3 border-t">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Kepala Madrasah</label>
                        <input type="text" name="headmaster_name" value="{{ $settings['headmaster_name'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">NIP / Keterangan</label>
                        <input type="text" name="headmaster_nip" value="{{ $settings['headmaster_nip'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Foto Kepala Madrasah</label>
                        <input type="file" name="headmaster_photo" accept="image/*" class="w-full border rounded-lg px-3 py-1.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Sambutan Kepala Madrasah</label>
                    <textarea name="headmaster_quote" rows="3" class="w-full border rounded-lg px-3 py-2">{{ $settings['headmaster_quote'] ?? '' }}</textarea>
                </div>

                <div class="grid md:grid-cols-2 gap-4 pt-3 border-t">
                    <div>
                        <label class="block text-sm font-medium mb-1">Visi</label>
                        <textarea name="vision" rows="3" class="w-full border rounded-lg px-3 py-2">{{ $settings['vision'] ?? '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Misi</label>
                        <textarea name="mission" rows="3" class="w-full border rounded-lg px-3 py-2">{{ $settings['mission'] ?? '' }}</textarea>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Sejarah Singkat</label>
                    <textarea name="history" rows="3" class="w-full border rounded-lg px-3 py-2">{{ $settings['history'] ?? '' }}</textarea>
                </div>

                <div class="grid md:grid-cols-3 gap-4 pt-3 border-t">
                    <div>
                        <label class="block text-sm font-medium mb-1">Alamat</label>
                        <input type="text" name="address" value="{{ $settings['address'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Telepon / WhatsApp</label>
                        <input type="text" name="phone" value="{{ $settings['phone'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Email</label>
                        <input type="email" name="email" value="{{ $settings['email'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>

                <div class="md:col-span-2 pt-4 border-t border-slate-200">
    <h3 class="font-bold text-slate-800 mb-3"><i class="fa-solid fa-robot text-emerald-600 mr-1"></i> Pengaturan AI Maskot (EMA & EMU)</h3>
    <div class="space-y-3">
        <div>
            <label class="block text-sm font-medium mb-1">Gemini API Key</label>
            <input type="password" name="gemini_api_key" value="{{ $settings['gemini_api_key'] ?? '' }}" placeholder="Tempel API Key dari Google AI Studio (AIza...)" class="w-full border rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Pengetahuan Tambahan EMA & EMU (Opsional)</label>
            <textarea name="ema_emu_knowledge" rows="3" placeholder="cth: Jam masuk pukul 07.00 WIB, seragam hari Senin putih abu-abu, alamat di Margoyoso..." class="w-full border rounded-lg px-3 py-2 text-sm">{{ $settings['ema_emu_knowledge'] ?? '' }}</textarea>
        </div>
    </div>
</div>


                <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-2.5 rounded-xl">
                    <i class="fa-solid fa-save mr-1"></i> Simpan Pengaturan
                </button>
            </form>
        </div>
        @endif

                @if($tab === 'literacy' && in_array('literacy', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-1">Tulis Karya Baru (Sudut Literasi)</h2>
                <p class="text-sm text-slate-500 mb-4">Karya yang dipublikasikan akan tampil di halaman <a href="{{ route('literacy.index') }}" target="_blank" class="text-emerald-700 underline font-semibold">/literasi</a>.</p>
                <form action="{{ route('admin.literacy.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Judul Karya *</label>
                            <input type="text" name="title" required placeholder="cth: Senja di Halaman Madrasah" class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Kategori *</label>
                            <select name="category" required class="w-full border rounded-lg px-3 py-2">
                                <option value="Puisi">Puisi</option>
                                <option value="Cerpen">Cerpen</option>
                                <option value="Artikel">Artikel</option>
                                <option value="Esai">Esai</option>
                                <option value="Resensi Buku">Resensi Buku</option>
                                <option value="Karya Lainnya">Karya Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Nama Penulis *</label>
                            <input type="text" name="author_name" required value="{{ auth()->user()->name }}" class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Status / Kelas Penulis *</label>
                            <input type="text" name="author_role" required placeholder="cth: Siswa XI-1 / Guru Bahasa" class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Gambar Sampul (Opsional)</label>
                            <input type="file" name="cover_image" accept="image/*" class="w-full border rounded-lg px-3 py-1.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Isi Karya *</label>
                        <textarea name="content" rows="8" required placeholder="Tulis puisi, cerpen, atau artikel di sini..." class="w-full border rounded-lg px-3 py-2"></textarea>
                    </div>
                    <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-2.5 rounded-xl">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Publikasikan Karya
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-lg mb-4">Daftar Karya Terpublikasi ({{ count($literacies) }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="p-3">Judul & Kategori</th>
                                <th class="p-3">Penulis</th>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($literacies as $l)
                                <tr>
                                    <td class="p-3">
                                        <a href="{{ route('literacy.show', $l['slug']) }}" target="_blank" class="font-semibold text-emerald-700 hover:underline">{{ $l['title'] }}</a>
                                        <div><span class="text-xs px-2 py-0.5 bg-slate-100 rounded">{{ $l['category'] }}</span></div>
                                    </td>
                                    <td class="p-3">
                                        <div class="font-medium">{{ $l['author_name'] }}</div>
                                        <div class="text-xs text-slate-400">{{ $l['author_role'] }}</div>
                                    </td>
                                    <td class="p-3 text-xs text-slate-500">{{ $l['created_at'] ?? '-' }}</td>
                                    <td class="p-3 text-right">
                                        @if($isSuperAdmin || ($l['author_id'] ?? null) === auth()->id())
                                            <form action="{{ route('admin.literacy.destroy', $l['id']) }}" method="POST" onsubmit="return confirm('Hapus karya ini?')">
                                                @csrf @method('DELETE')
                                                <button class="text-red-600 hover:underline text-xs">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-4 text-center text-slate-400">Belum ada karya literasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

                        @if($tab === 'graduation' && in_array('graduation', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-1">Pengaturan Jadwal Pengumuman Kelulusan</h2>
                <p class="text-sm text-slate-500 mb-4">Halaman publik <a href="{{ route('graduation.show') }}" target="_blank" class="text-emerald-700 underline font-semibold">/kelulusan</a> akan menampilkan hitung mundur (countdown) sebelum waktu buka tiba.</p>
                <form action="{{ route('admin.graduation.settings') }}" method="POST" class="grid md:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium mb-1">Tanggal & Jam Pengumuman Dibuka</label>
                        <input type="datetime-local" name="graduation_open_at" required value="{{ $settings['graduation_open_at'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Tahun Pelajaran</label>
                        <input type="text" name="graduation_year" value="{{ $settings['graduation_year'] ?? '2025/2026' }}" placeholder="cth: 2025/2026" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Pesan / Ucapan Kepala Madrasah (Tampil saat Lulus)</label>
                        <input type="text" name="graduation_message" value="{{ $settings['graduation_message'] ?? '' }}" placeholder="cth: Selamat menempuh jenjang berikutnya, jaga nama baik madrasah." class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl">
                            <i class="fa-solid fa-save mr-1"></i> Simpan Jadwal Kelulusan
                        </button>
                    </div>
                </form>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl shadow-sm p-6 border-2 border-emerald-100">
                    <h2 class="text-lg font-bold mb-1"><i class="fa-solid fa-file-excel text-emerald-700 mr-1"></i> Import Excel Kelas XII</h2>
                    <p class="text-xs text-slate-500 mb-3">Baris pertama Excel wajib punya kolom: <code>NISN</code>, <code>Nama</code>, <code>Kelas</code>, <code>Status</code> (LULUS / DITUNDA).</p>
                    <form action="{{ route('admin.graduation.import') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <input type="file" name="excel_file" required accept=".xlsx,.csv" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl text-sm">
                            <i class="fa-solid fa-upload mr-1"></i> Import Data Kelulusan
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 border-2 border-amber-100">
                    <h2 class="text-lg font-bold mb-1"><i class="fa-solid fa-file-pdf text-amber-600 mr-1"></i> Upload Massal SKL (Auto-Match NISN)</h2>
                    <p class="text-xs text-slate-500 mb-3">Pilih banyak file PDF sekaligus. Beri nama tiap file sesuai NISN (cth: <code>0081234567.pdf</code>), sistem otomatis memasangkan ke siswa.</p>
                    <form action="{{ route('admin.graduation.sklBulk') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <input type="file" name="skl_files[]" multiple required accept=".pdf" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-semibold px-5 py-2 rounded-xl text-sm">
                            <i class="fa-solid fa-cloud-arrow-up mr-1"></i> Upload & Cocokkan SKL
                        </button>
                    </form>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-lg font-bold mb-3">Tambah Manual 1 Siswa Kelas XII</h2>
                <form action="{{ route('admin.graduation.store') }}" method="POST" enctype="multipart/form-data" class="grid md:grid-cols-5 gap-3">
                    @csrf
                    <input type="text" name="nisn" required placeholder="NISN *" class="border rounded-lg px-3 py-2 text-sm">
                    <input type="text" name="name" required placeholder="Nama Lengkap *" class="border rounded-lg px-3 py-2 text-sm">
                    <input type="text" name="class_name" required placeholder="Kelas (cth: 12-1) *" class="border rounded-lg px-3 py-2 text-sm">
                    <select name="status" class="border rounded-lg px-3 py-2 text-sm">
                        <option value="LULUS">LULUS</option>
                        <option value="DITUNDA">DITUNDA</option>
                    </select>
                    <input type="file" name="skl_file" accept=".pdf" class="border rounded-lg px-2 py-1.5 text-xs" title="File SKL PDF (Opsional)">
                    <div class="md:col-span-5">
                        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-semibold px-5 py-2 rounded-xl text-sm">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah Siswa
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="font-bold text-lg">Daftar Kelulusan Kelas XII ({{ count($graduations) }} Siswa)</h3>
                    @if(count($graduations) > 0)
                        <form action="{{ route('admin.graduation.destroyAll') }}" method="POST" onsubmit="return confirm('Hapus SEMUA data kelulusan dan file SKL?')">
                            @csrf @method('DELETE')
                            <button class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg">Hapus Semua</button>
                        </form>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="p-2.5">NISN</th>
                                <th class="p-2.5">Nama Siswa</th>
                                <th class="p-2.5">Kelas</th>
                                <th class="p-2.5">Status</th>
                                <th class="p-2.5">File SKL (PDF)</th>
                                <th class="p-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($graduations as $g)
                                <tr>
                                    <td class="p-2.5 font-mono font-semibold">{{ $g['nisn'] }}</td>
                                    <td class="p-2.5 font-medium text-sm">{{ $g['name'] }}</td>
                                    <td class="p-2.5">{{ $g['class_name'] }}</td>
                                    <td class="p-2.5">
                                        @if(($g['status'] ?? '') === 'LULUS')
                                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded font-bold">LULUS</span>
                                        @else
                                            <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded font-bold">DITUNDA</span>
                                        @endif
                                    </td>
                                    <td class="p-2.5">
                                        <div class="flex items-center gap-2">
                                            @if(!empty($g['skl_file']))
                                                <a href="{{ asset('storage/' . $g['skl_file']) }}" target="_blank" class="px-2 py-1 bg-emerald-100 text-emerald-800 rounded font-semibold hover:underline">Lihat PDF</a>
                                            @else
                                                <span class="text-slate-400">Belum ada</span>
                                            @endif
                                            <form action="{{ route('admin.graduation.skl', $g['id']) }}" method="POST" enctype="multipart/form-data" class="inline-flex items-center gap-1">
                                                @csrf
                                                <input type="file" name="skl_file" required accept=".pdf" class="text-[11px] w-36">
                                                <button class="bg-slate-700 hover:bg-slate-900 text-white px-2 py-1 rounded text-[11px]">Upload</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="p-2.5 text-right">
                                        <form action="{{ route('admin.graduation.destroy', $g['id']) }}" method="POST" onsubmit="return confirm('Hapus data ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-4 text-center text-slate-400">Belum ada data kelulusan kelas XII.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

                @if($tab === 'ppdb' && in_array('ppdb', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-1">Pengaturan Jadwal Pendaftaran (PPDB)</h2>
                <p class="text-sm text-slate-500 mb-4">Formulir publik di <a href="{{ route('ppdb.show') }}" target="_blank" class="text-emerald-700 underline font-semibold">/ppdb</a> akan otomatis buka & tutup sesuai jadwal ini.</p>
                <form action="{{ route('admin.ppdb.settings') }}" method="POST" class="grid md:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium mb-1">Tanggal & Jam Buka</label>
                        <input type="datetime-local" name="ppdb_start" required value="{{ $settings['ppdb_start'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Tanggal & Jam Tutup</label>
                        <input type="datetime-local" name="ppdb_end" required value="{{ $settings['ppdb_end'] ?? '' }}" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Pengumuman / Info Singkat PPDB (Opsional)</label>
                        <input type="text" name="ppdb_info" value="{{ $settings['ppdb_info'] ?? '' }}" placeholder="cth: Tahun Ajaran 2026/2027 - Gratis Biaya Pendaftaran" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl">
                            <i class="fa-solid fa-save mr-1"></i> Simpan Jadwal PPDB
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-1">Input Pendaftar oleh Panitia</h2>
                <p class="text-sm text-slate-500 mb-4">Gunakan form ini jika siswa mendaftar langsung di sekolah dan diisikan oleh panitia (tetap bisa diisi kapan saja).</p>
                <form action="{{ route('admin.ppdb.store') }}" method="POST" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-4">
                    @csrf
                    <input type="text" name="name" required placeholder="Nama Lengkap *" class="border rounded-lg px-3 py-2">
                    <input type="text" name="nisn" placeholder="NISN (Opsional)" class="border rounded-lg px-3 py-2">
                    <input type="text" name="nik" placeholder="NIK (Opsional)" class="border rounded-lg px-3 py-2">
                    <select name="gender" required class="border rounded-lg px-3 py-2">
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                    <input type="text" name="birth_place" required placeholder="Tempat Lahir *" class="border rounded-lg px-3 py-2">
                    <input type="date" name="birth_date" required class="border rounded-lg px-3 py-2">
                    <input type="text" name="origin_school" required placeholder="Asal Sekolah (MTs/SMP) *" class="border rounded-lg px-3 py-2">
                    <input type="text" name="parent_name" required placeholder="Nama Orang Tua/Wali *" class="border rounded-lg px-3 py-2">
                    <input type="text" name="phone" required placeholder="No. HP / WA *" class="border rounded-lg px-3 py-2">
                    <input type="text" name="address" required placeholder="Alamat Lengkap *" class="md:col-span-2 border rounded-lg px-3 py-2">
                    <input type="file" name="kk_file" accept=".jpg,.jpeg,.png,.pdf" class="border rounded-lg px-3 py-1.5 text-xs" title="Upload KK (Opsional)">
                    <div class="md:col-span-3">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl">
                            <i class="fa-solid fa-user-plus mr-1"></i> Simpan Pendaftar
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="font-bold text-lg">Data Pendaftar Masuk ({{ count($ppdbList) }})</h3>
                    <a href="{{ route('admin.ppdb.export') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                        <i class="fa-solid fa-file-excel mr-1"></i> Export Excel (CSV)
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="p-2.5">No Daftar</th>
                                <th class="p-2.5">Nama</th>
                                <th class="p-2.5">L/P</th>
                                <th class="p-2.5">Asal Sekolah</th>
                                <th class="p-2.5">Ortu & No WA</th>
                                <th class="p-2.5">Berkas KK</th>
                                <th class="p-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($ppdbList as $p)
                                <tr>
                                    <td class="p-2.5 font-mono text-emerald-700">{{ $p['reg_no'] ?? '-' }}</td>
                                    <td class="p-2.5">
                                        <div class="font-semibold text-sm">{{ $p['name'] }}</div>
                                        <div class="text-slate-500">NISN: {{ $p['nisn'] ?: '-' }} | NIK: {{ $p['nik'] ?: '-' }}</div>
                                    </td>
                                    <td class="p-2.5">{{ $p['gender'] }}</td>
                                    <td class="p-2.5">{{ $p['origin_school'] }}</td>
                                    <td class="p-2.5">
                                        <div>{{ $p['parent_name'] }}</div>
                                        <div class="text-emerald-700 font-medium">{{ $p['phone'] }}</div>
                                    </td>
                                    <td class="p-2.5">
                                        @if(!empty($p['kk_file']))
                                            <a href="{{ asset('storage/' . $p['kk_file']) }}" target="_blank" class="px-2 py-1 bg-emerald-100 text-emerald-800 rounded font-semibold hover:underline">Lihat KK</a>
                                        @else
                                            <span class="text-slate-400">Belum Upload</span>
                                        @endif
                                    </td>
                                    <td class="p-2.5 text-right">
                                        <form action="{{ route('admin.ppdb.destroy', $p['id']) }}" method="POST" onsubmit="return confirm('Hapus data pendaftar ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-slate-400">Belum ada pendaftar masuk.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        @if($tab === 'students' && in_array('students', $permissions))
        <div class="space-y-6">
            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl shadow-sm p-6 border-2 border-emerald-100">
                    <h2 class="text-lg font-bold mb-1"><i class="fa-solid fa-file-excel text-emerald-700 mr-1"></i> Import Excel (Template SILAKAN)</h2>
                    <p class="text-xs text-slate-500 mb-4">Upload langsung file <strong>Template_Data_Siswa.xlsx</strong> atau CSV. Kolom <code>Jenjang</code> + <code>Paralel</code> otomatis digabung jadi <code>Kelas</code> (cth: 10-1).</p>
                    <form action="{{ route('admin.students.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="file" name="excel_file" required accept=".xlsx,.csv" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl text-sm">
                            <i class="fa-solid fa-upload mr-1"></i> Upload & Import Siswa
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold mb-1">Tambah Manual / Copy-Paste Massal</h2>
                    <p class="text-xs text-slate-500 mb-4">Masukkan nama kelas, lalu tempel daftar nama siswa (1 baris = 1 siswa).</p>
                    <form action="{{ route('admin.students.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="text" name="class_name" required placeholder="Nama Kelas (cth: 10-1)" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <textarea name="names_bulk" rows="3" required placeholder="Ahmad Fauzi" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-semibold px-5 py-2 rounded-xl text-sm">
                            <i class="fa-solid fa-plus mr-1"></i> Simpan Manual
                        </button>
                    </form>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="font-bold text-lg">Daftar Siswa Tersimpan ({{ count($students) }} Siswa)</h3>
                    <div class="flex items-center gap-2">
                        <input type="text" id="searchStudent" onkeyup="filterStudents()" placeholder="Cari Nama / NIS / Kelas..." class="border rounded-lg px-3 py-1.5 text-xs">
                        @if(count($students) > 0)
                            <form action="{{ route('admin.students.destroyAll') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus SEMUA data siswa?')">
                                @csrf @method('DELETE')
                                <button class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg">Hapus Semua</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table id="studentTable" class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="p-3">No</th>
                                <th class="p-3">NIS</th>
                                <th class="p-3">Nama Siswa</th>
                                <th class="p-3">L/P</th>
                                <th class="p-3">Kelas</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($students as $i => $s)
                                <tr class="student-row">
                                    <td class="p-3">{{ $i + 1 }}</td>
                                    <td class="p-3 text-slate-500">{{ $s['nis'] ?? '-' }}</td>
                                    <td class="p-3 font-medium">{{ $s['name'] ?? '-' }}</td>
                                    <td class="p-3">{{ $s['gender'] ?? '-' }}</td>
                                    <td class="p-3 font-semibold text-emerald-700">{{ $s['class_name'] ?? '-' }}</td>
                                    <td class="p-3"><span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-xs">{{ $s['status'] ?? 'Aktif' }}</span></td>
                                    <td class="p-3 text-right">
                                        <form action="{{ route('admin.students.destroy', $s['id']) }}" method="POST" onsubmit="return confirm('Hapus siswa ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline text-xs">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-slate-400">Belum ada data siswa.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <script>
            function filterStudents() {
                const q = document.getElementById('searchStudent').value.toLowerCase();
                document.querySelectorAll('.student-row').forEach(row => {
                    row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
                });
            }
        </script>
        @endif


        @if($tab === 'teachers' && in_array('teachers', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-4">Tambah Guru & Tendik</h2>
                <form action="{{ route('admin.teachers.store') }}" method="POST" class="grid md:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Lengkap & Gelar</label>
                        <input type="text" name="name" required placeholder="cth: Drs. Ahmad Subarjo, M.Pd" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Kategori</label>
                        <select name="type" class="w-full border rounded-lg px-3 py-2">
                            <option value="Guru">Guru</option>
                            <option value="Tendik">Tenaga Kependidikan (Tendik / TU)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Mata Pelajaran / Jabatan</label>
                        <input type="text" name="subject" placeholder="cth: Matematika / Operator Madrasah" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Wali Kelas (Kosongkan jika bukan)</label>
                        <input type="text" name="homeroom_class" placeholder="cth: XII.1" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah Guru/Tendik
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-lg mb-4">Daftar Guru & Tendik ({{ count($teachers) }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="p-3">Nama</th>
                                <th class="p-3">Kategori</th>
                                <th class="p-3">Mapel / Jabatan</th>
                                <th class="p-3">Wali Kelas</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($teachers as $t)
                                <tr>
                                    <td class="p-3 font-medium">{{ $t['name'] }}</td>
                                    <td class="p-3">{{ $t['type'] }}</td>
                                    <td class="p-3">{{ $t['subject'] ?: '-' }}</td>
                                    <td class="p-3">
                                        @if(!empty($t['homeroom_class']))
                                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-xs font-semibold">Wali Kelas {{ $t['homeroom_class'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-right">
                                        <form action="{{ route('admin.teachers.destroy', $t['id']) }}" method="POST" onsubmit="return confirm('Hapus data ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline text-xs">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-4 text-center text-slate-400">Belum ada data guru/tendik.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        @if($tab === 'accreditation' && in_array('accreditation', $permissions))
        <div class="bg-white rounded-2xl shadow-sm p-6 max-w-2xl">
            <h2 class="text-xl font-bold mb-4">Sertifikat Akreditasi Madrasah</h2>
            <form action="{{ route('admin.accreditation.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium mb-1">Peringkat Akreditasi (Tampil di Kartu Depan)</label>
                    <input type="text" name="stat_accred" required value="{{ $settings['stat_accred'] ?? 'A' }}" placeholder="cth: A" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Keterangan / Nomor SK (Opsional)</label>
                    <input type="text" name="accreditation_desc" value="{{ $settings['accreditation_desc'] ?? '' }}" placeholder="cth: Terakreditasi A (Unggul) - Berlaku s.d. 2029" class="w-full border rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Upload File Sertifikat (PDF, JPG, atau PNG - Maks 5MB)</label>
                    <input type="file" name="accreditation_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>

                @if(!empty($settings['accreditation_file']))
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm flex items-center justify-between">
                        <span class="text-emerald-800"><i class="fa-solid fa-file-circle-check mr-1"></i> File sertifikat sudah terunggah.</span>
                        <a href="{{ asset('storage/' . $settings['accreditation_file']) }}" target="_blank" class="text-emerald-700 font-semibold underline">Lihat File</a>
                    </div>
                @endif

                <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2.5 rounded-xl">
                    <i class="fa-solid fa-upload mr-1"></i> Simpan Akreditasi
                </button>
            </form>
        </div>
        @endif

        @if($tab === 'extracurriculars' && in_array('extracurriculars', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-4">Tambah Ekstrakurikuler</h2>
                <form action="{{ route('admin.extracurriculars.store') }}" method="POST" class="grid md:grid-cols-3 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Ekskul</label>
                        <input type="text" name="name" required placeholder="cth: Pramuka / Hadroh" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Pembina</label>
                        <input type="text" name="coach" required placeholder="cth: Ust. Ridwan, S.Pd" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Jadwal (Opsional)</label>
                        <input type="text" name="schedule" placeholder="cth: Jumat, 14.00 WIB" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <div class="md:col-span-3">
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah Ekskul
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-lg mb-4">Daftar Ekstrakurikuler ({{ count($extracurriculars) }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="p-3">Nama Ekskul</th>
                                <th class="p-3">Pembina</th>
                                <th class="p-3">Jadwal</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($extracurriculars as $e)
                                <tr>
                                    <td class="p-3 font-semibold">{{ $e['name'] }}</td>
                                    <td class="p-3">{{ $e['coach'] }}</td>
                                    <td class="p-3 text-slate-500">{{ $e['schedule'] ?: '-' }}</td>
                                    <td class="p-3 text-right">
                                        <form action="{{ route('admin.extracurriculars.destroy', $e['id']) }}" method="POST" onsubmit="return confirm('Hapus ekskul ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline text-xs">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-4 text-center text-slate-400">Belum ada data ekstrakurikuler.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        @if($tab === 'apps' && in_array('apps', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-4">Tambah Portal Aplikasi</h2>
                <form action="{{ route('admin.apps.store') }}" method="POST" class="grid md:grid-cols-2 gap-4">
                    @csrf
                    <input type="text" name="name" required placeholder="Nama Aplikasi (cth: CBT Ujian)" class="border rounded-lg px-3 py-2">
                    <input type="text" name="url" required placeholder="Link URL (https://...)" class="border rounded-lg px-3 py-2">
                    <input type="text" name="description" placeholder="Deskripsi Singkat" class="border rounded-lg px-3 py-2">
                    <input type="text" name="badge" required value="Aktif" placeholder="Badge (cth: Ujian / Akademik)" class="border rounded-lg px-3 py-2">
                    <input type="text" name="icon" value="fa-solid fa-laptop-code" placeholder="Icon FontAwesome" class="border rounded-lg px-3 py-2">
                    <input type="number" name="order" value="0" placeholder="Urutan" class="border rounded-lg px-3 py-2">
                    <div class="md:col-span-2">
                        <button type="submit" class="bg-emerald-700 text-white font-semibold px-5 py-2 rounded-xl">Tambah Aplikasi</button>
                    </div>
                </form>
            </div>
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-lg mb-4">Daftar Aplikasi</h3>
                <div class="space-y-3">
                    @foreach($apps as $app)
                        <div class="flex items-center justify-between p-3 border rounded-xl">
                            <div>
                                <div class="font-semibold">{{ $app->name }} <span class="text-xs bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">{{ $app->badge }}</span></div>
                                <div class="text-xs text-slate-500">{{ $app->url }}</div>
                            </div>
                            <form action="{{ route('admin.apps.destroy', $app) }}" method="POST" onsubmit="return confirm('Hapus aplikasi ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs hover:underline">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        @if($tab === 'posts' && in_array('posts', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-4">Tulis Berita Baru</h2>
                <form action="{{ route('admin.posts.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid md:grid-cols-2 gap-4">
                        <input type="text" name="title" required placeholder="Judul Berita" class="border rounded-lg px-3 py-2">
                        <input type="text" name="category" required value="Kegiatan" placeholder="Kategori" class="border rounded-lg px-3 py-2">
                    </div>
                    <input type="file" name="image" accept="image/*" class="border rounded-lg px-3 py-1.5 text-sm w-full">
                    <textarea name="content" rows="5" required placeholder="Isi berita..." class="w-full border rounded-lg px-3 py-2"></textarea>
                    <button type="submit" class="bg-emerald-700 text-white font-semibold px-5 py-2 rounded-xl">Publikasikan</button>
                </form>
            </div>
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-lg mb-4">Daftar Berita</h3>
                <div class="space-y-3">
                    @foreach($posts as $post)
                        <div class="flex items-center justify-between p-3 border rounded-xl">
                            <div>
                                <div class="font-semibold">{{ $post->title }}</div>
                                <div class="text-xs text-slate-500">{{ $post->category }} • {{ $post->created_at->format('d M Y') }}</div>
                            </div>
                            <form action="{{ route('admin.posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus berita?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs hover:underline">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        @if($tab === 'galleries' && in_array('galleries', $permissions))
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-4">Upload Foto Galeri</h2>
                <form action="{{ route('admin.galleries.store') }}" method="POST" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-4">
                    @csrf
                    <input type="text" name="title" required placeholder="Judul Foto" class="border rounded-lg px-3 py-2">
                    <input type="text" name="category" required value="Dokumentasi" placeholder="Kategori" class="border rounded-lg px-3 py-2">
                    <input type="file" name="image" required accept="image/*" class="border rounded-lg px-3 py-1.5 text-sm">
                    <div class="md:col-span-3">
                        <button type="submit" class="bg-emerald-700 text-white font-semibold px-5 py-2 rounded-xl">Upload Foto</button>
                    </div>
                </form>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach($galleries as $g)
                    <div class="bg-white rounded-xl overflow-hidden shadow-sm">
                        <img src="{{ asset('storage/' . $g->image) }}" class="w-full h-36 object-cover">
                        <div class="p-3 flex items-center justify-between">
                            <span class="text-xs font-medium truncate">{{ $g->title }}</span>
                            <form action="{{ route('admin.galleries.destroy', $g) }}" method="POST" onsubmit="return confirm('Hapus foto?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($tab === 'staff' && $isSuperAdmin)
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-xl font-bold mb-1">Tambah Akun Staf / Bawahan Admin</h2>
                <p class="text-sm text-slate-500 mb-4">Buat akun khusus dan centang menu apa saja yang boleh diisi oleh staf tersebut.</p>
                <form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid md:grid-cols-3 gap-4">
                        <input type="text" name="name" required placeholder="Nama Staf (cth: Staf Kesiswaan)" class="border rounded-lg px-3 py-2">
                        <input type="email" name="email" required placeholder="Email Login" class="border rounded-lg px-3 py-2">
                        <input type="password" name="password" required placeholder="Password (min. 6 karakter)" class="border rounded-lg px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-2">Hak Akses Menu:</label>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-sm">
                            @foreach(['ppdb' => 'PPDB (Siswa Baru)', 'graduation' => 'Kelulusan & SKL', 'literacy' => 'Sudut Literasi', 'students' => 'Peserta Didik', 'teachers' => 'Guru & Tendik', 'accreditation' => 'Akreditasi', 'extracurriculars' => 'Ekstrakurikuler', 'posts' => 'Berita', 'galleries' => 'Galeri', 'apps' => 'Portal Aplikasi', 'settings' => 'Profil Web'] as $modKey => $modLabel)
                                <label class="flex items-center gap-2 p-2 border rounded-lg cursor-pointer hover:bg-slate-50">
                                    <input type="checkbox" name="permissions[]" value="{{ $modKey }}" class="rounded text-emerald-600">
                                    <span>{{ $modLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl">
                        <i class="fa-solid fa-user-plus mr-1"></i> Buat Akun Staf
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-lg mb-4">Daftar Akun Staf Aktif</h3>
                <div class="space-y-3">
                    @forelse($staffUsers as $staf)
                        <div class="flex flex-col md:flex-row md:items-center justify-between p-4 border rounded-xl gap-3">
                            <div>
                                <div class="font-semibold">{{ $staf->name }} <span class="text-xs text-slate-500">({{ $staf->email }})</span></div>
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @foreach($allStaffPerms[$staf->id] ?? [] as $p)
                                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-xs">{{ $p }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <form action="{{ route('admin.staff.destroy', $staf) }}" method="POST" onsubmit="return confirm('Hapus akun staf ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs font-semibold hover:underline">Hapus Akun</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada akun staf tambahan.</p>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

    </main>
</div>

</body>
</html>
