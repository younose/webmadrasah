<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - {{ $settings['school_name'] ?? 'Madrasah' }}</title>
    @if(!empty($settings['school_logo']))
        <link rel="icon" href="{{ asset('storage/' . $settings['school_logo']) }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-slate-100 text-slate-800 font-['Plus_Jakarta_Sans']">

    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- SIDEBAR -->
        <aside class="lg:w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0">
            <div class="p-6 border-b border-slate-800 flex items-center gap-3">
                @if(!empty($settings['school_logo']))
                    <img src="{{ asset('storage/' . $settings['school_logo']) }}" class="w-9 h-9 rounded-xl object-contain bg-white p-1">
                @else
                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center">
                        <i class="fa-solid fa-mosque"></i>
                    </div>
                @endif
                <div>
                    <div class="font-extrabold text-white text-sm leading-tight">CMS Madrasah</div>
                    <div class="text-[11px] text-slate-400">Panel Administrator</div>
                </div>
            </div>

            <nav class="p-4 space-y-1.5 flex-1 text-sm font-semibold">
                <a href="{{ route('admin.dashboard', ['tab' => 'settings']) }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ $tab === 'settings' ? 'bg-emerald-600 text-white shadow' : 'hover:bg-slate-800' }}">
                    <i class="fa-solid fa-sliders w-5"></i> Profil & Tema
                </a>
                <a href="{{ route('admin.dashboard', ['tab' => 'apps']) }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ $tab === 'apps' ? 'bg-emerald-600 text-white shadow' : 'hover:bg-slate-800' }}">
                    <i class="fa-solid fa-grid-2 w-5"></i> Portal Aplikasi
                </a>
                <a href="{{ route('admin.dashboard', ['tab' => 'posts']) }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ $tab === 'posts' ? 'bg-emerald-600 text-white shadow' : 'hover:bg-slate-800' }}">
                    <i class="fa-solid fa-newspaper w-5"></i> Berita & Info
                </a>
                <a href="{{ route('admin.dashboard', ['tab' => 'galleries']) }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ $tab === 'galleries' ? 'bg-emerald-600 text-white shadow' : 'hover:bg-slate-800' }}">
                    <i class="fa-solid fa-images w-5"></i> Galeri Foto
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800 space-y-2">
                <a href="{{ route('home') }}" target="_blank" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white transition">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Website
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-red-600/20 hover:bg-red-600 text-red-400 hover:text-white text-xs font-bold transition">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-5 lg:p-8 max-w-6xl">
            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-lg"></i> {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- ==================== TAB 1: PENGATURAN & TEMA ==================== -->
            @if($tab === 'settings')
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                <h2 class="text-xl font-extrabold mb-1">Pengaturan Website, Logo, Background & Kepala Madrasah</h2>
                <p class="text-xs text-slate-500 mb-6">Ubah identitas madrasah, logo, foto background hero, profil kepala madrasah, warna default, dan kontak.</p>

                <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nama Madrasah</label>
                            <input type="text" name="school_name" value="{{ $settings['school_name'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Tema Warna Default</label>
                            <select name="default_theme" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                                <option value="emerald" {{ ($settings['default_theme'] ?? '') === 'emerald' ? 'selected' : '' }}>Hijau Emerald (Madrasah)</option>
                                <option value="navy" {{ ($settings['default_theme'] ?? '') === 'navy' ? 'selected' : '' }}>Biru Navy</option>
                                <option value="amber" {{ ($settings['default_theme'] ?? '') === 'amber' ? 'selected' : '' }}>Emas / Amber</option>
                                <option value="teal" {{ ($settings['default_theme'] ?? '') === 'teal' ? 'selected' : '' }}>Tosca / Teal</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Tagline / Slogan Hero</label>
                            <input type="text" name="tagline" value="{{ $settings['tagline'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>

                        <!-- LOGO MADRASAH -->
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center gap-4">
                            @if(!empty($settings['school_logo']))
                                <img src="{{ asset('storage/' . $settings['school_logo']) }}" class="w-16 h-16 object-contain rounded-xl bg-white p-1.5 border shadow-sm">
                            @endif
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Logo Madrasah (PNG transparan disarankan, maks 2MB)</label>
                                <input type="file" name="school_logo" accept="image/*" class="text-xs">
                            </div>
                        </div>

                        <!-- BACKGROUND HERO -->
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Foto Background Hero (Otomatis blur halus, maks 5MB)</label>
                            @if(!empty($settings['hero_bg']))
                                <img src="{{ asset('storage/' . $settings['hero_bg']) }}" class="h-16 w-40 object-cover rounded-lg mb-2 border">
                            @endif
                            <input type="file" name="hero_bg" accept="image/*" class="text-xs">
                        </div>
                    </div>

                    <!-- PROFIL KEPALA MADRASAH -->
                    <div class="p-5 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-4">
                        <h3 class="font-extrabold text-sm text-emerald-800 uppercase tracking-wider">
                            <i class="fa-solid fa-user-tie mr-1.5"></i> Profil Kepala Madrasah
                        </h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Nama Lengkap Kepala Madrasah</label>
                                <input type="text" name="headmaster_name" value="{{ $settings['headmaster_name'] ?? '' }}" placeholder="cth: Mahmud Yunus, SE" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">NIP Kepala Madrasah</label>
                                <input type="text" name="headmaster_nip" value="{{ $settings['headmaster_nip'] ?? '' }}" placeholder="cth: 19750412 200501 1 002" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-600 mb-1">Sambutan Singkat Kepala Madrasah</label>
                                <textarea name="headmaster_quote" rows="3" placeholder="Assalamu'alaikum Wr. Wb. Selamat datang di portal resmi madrasah..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">{{ $settings['headmaster_quote'] ?? '' }}</textarea>
                            </div>
                            <div class="md:col-span-2 flex items-center gap-4">
                                @if(!empty($settings['headmaster_photo']))
                                    <img src="{{ asset('storage/' . $settings['headmaster_photo']) }}" class="w-20 h-20 object-cover rounded-2xl border-2 border-emerald-500 shadow">
                                @endif
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto Kepala Madrasah (maks 4MB)</label>
                                    <input type="file" name="headmaster_photo" accept="image/*" class="text-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-2 border-t">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Jumlah Siswa</label>
                            <input type="text" name="stat_students" value="{{ $settings['stat_students'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Guru & Tendik</label>
                            <input type="text" name="stat_teachers" value="{{ $settings['stat_teachers'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Akreditasi</label>
                            <input type="text" name="stat_accred" value="{{ $settings['stat_accred'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Ekstrakurikuler</label>
                            <input type="text" name="stat_ekskul" value="{{ $settings['stat_ekskul'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                    </div>

                    <div class="space-y-4 pt-2 border-t">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Visi Madrasah</label>
                            <textarea name="vision" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ $settings['vision'] ?? '' }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Misi Madrasah (1 baris = 1 poin)</label>
                            <textarea name="mission" rows="4" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ $settings['mission'] ?? '' }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Sejarah Singkat Madrasah</label>
                            <textarea name="history" rows="4" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ $settings['history'] ?? '' }}</textarea>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-3 gap-4 pt-2 border-t">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Alamat</label>
                            <input type="text" name="address" value="{{ $settings['address'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">No. WhatsApp (format 628...)</label>
                            <input type="text" name="phone" value="{{ $settings['phone'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Email Madrasah</label>
                            <input type="email" name="email" value="{{ $settings['email'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Link Embed Google Maps (src iframe)</label>
                            <input type="text" name="maps_embed" value="{{ $settings['maps_embed'] ?? '' }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs">
                        </div>
                    </div>

                    <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Semua Pengaturan
                    </button>
                </form>
            </div>

            <!-- ==================== TAB 2: PORTAL APLIKASI ==================== -->
            @elseif($tab === 'apps')
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-lg font-extrabold mb-4">Tambah Aplikasi ke Portal</h2>
                    <form method="POST" action="{{ route('admin.apps.store') }}" class="grid md:grid-cols-3 gap-4">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Aplikasi (cth: CBT Ujian)" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <input type="text" name="url" required placeholder="URL Lengkap (https://...)" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <input type="text" name="icon" placeholder="Ikon FontAwesome (fa-solid fa-globe)" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <input type="text" name="description" placeholder="Deskripsi singkat aplikasi..." class="md:col-span-2 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        <div class="flex gap-2">
                            <select name="badge" class="flex-1 px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                                <option value="Aktif">Aktif</option>
                                <option value="Baru">Baru</option>
                                <option value="Maintenance">Maintenance</option>
                            </select>
                            <input type="number" name="order" value="0" placeholder="Urutan" class="w-20 px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Aplikasi
                            </button>
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-lg font-extrabold mb-4">Daftar Portal Aplikasi ({{ $apps->count() }})</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs uppercase bg-slate-50 text-slate-500 border-b">
                                <tr>
                                    <th class="py-3 px-4">Aplikasi</th>
                                    <th class="py-3 px-4">URL</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($apps as $app)
                                <tr>
                                    <td class="py-3 px-4 font-semibold">
                                        <i class="{{ $app->icon }} text-emerald-600 mr-2"></i>{{ $app->name }}
                                        <div class="text-xs text-slate-400 font-normal">{{ $app->description }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-blue-600 truncate max-w-[200px]">{{ $app->url }}</td>
                                    <td class="py-3 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $app->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                            {{ $app->is_active ? $app->badge : 'Disembunyikan' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                        <button onclick='openEditApp(@json($app))' class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-700 text-xs font-bold hover:bg-amber-200">Edit</button>
                                        <form method="POST" action="{{ route('admin.apps.destroy', $app) }}" class="inline" onsubmit="return confirm('Hapus aplikasi ini?')">
                                            @csrf @method('DELETE')
                                            <button class="px-3 py-1.5 rounded-lg bg-red-100 text-red-700 text-xs font-bold hover:bg-red-200">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- MODAL EDIT APLIKASI -->
            <div id="editAppModal" class="hidden fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
                    <h3 class="text-lg font-extrabold mb-4">Edit Portal Aplikasi</h3>
                    <form id="editAppForm" method="POST" class="space-y-3">
                        @csrf @method('PUT')
                        <input type="text" id="e_name" name="name" required class="w-full px-3.5 py-2 rounded-xl border text-sm" placeholder="Nama">
                        <input type="text" id="e_url" name="url" required class="w-full px-3.5 py-2 rounded-xl border text-sm" placeholder="URL (https://...)">
                        <input type="text" id="e_icon" name="icon" class="w-full px-3.5 py-2 rounded-xl border text-sm" placeholder="Ikon FontAwesome">
                        <input type="text" id="e_desc" name="description" class="w-full px-3.5 py-2 rounded-xl border text-sm" placeholder="Deskripsi">
                        <div class="grid grid-cols-2 gap-3">
                            <select id="e_badge" name="badge" class="px-3 py-2 rounded-xl border text-sm">
                                <option value="Aktif">Aktif</option>
                                <option value="Baru">Baru</option>
                                <option value="Maintenance">Maintenance</option>
                            </select>
                            <input type="number" id="e_order" name="order" class="px-3 py-2 rounded-xl border text-sm" placeholder="Urutan">
                        </div>
                        <label class="flex items-center gap-2 text-sm font-semibold">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="e_active" name="is_active" value="1" class="rounded"> Tampilkan di Halaman Depan
                        </label>
                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" onclick="document.getElementById('editAppModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-200 text-xs font-bold">Batal</button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ==================== TAB 3: BERITA & PENGUMUMAN ==================== -->
            @elseif($tab === 'posts')
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-lg font-extrabold mb-4">Tulis Berita / Pengumuman Baru</h2>
                    <form method="POST" action="{{ route('admin.posts.store') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid md:grid-cols-3 gap-4">
                            <input type="text" name="title" required placeholder="Judul Berita / Pengumuman" class="md:col-span-2 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                            <select name="category" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                                <option value="Berita">Berita</option>
                                <option value="Pengumuman">Pengumuman</option>
                                <option value="Prestasi">Prestasi</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Foto Sampul (Opsional, maks 3MB)</label>
                            <input type="file" name="image" accept="image/*" class="text-sm">
                        </div>
                        <textarea name="content" rows="5" required placeholder="Tulis isi berita lengkap di sini..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">
                            <i class="fa-solid fa-paper-plane mr-1"></i> Publikasikan
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-lg font-extrabold mb-4">Daftar Berita ({{ $posts->count() }})</h2>
                    <div class="divide-y">
                        @foreach($posts as $post)
                        <div class="py-3 flex items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 mr-2">{{ $post->category }}</span>
                                <a href="{{ route('post.show', $post->slug) }}" target="_blank" class="font-bold text-sm hover:text-emerald-600">{{ $post->title }}</a>
                                <div class="text-xs text-slate-400 mt-0.5">{{ $post->created_at->format('d M Y H:i') }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Hapus berita ini?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 rounded-lg bg-red-100 text-red-700 text-xs font-bold hover:bg-red-200">Hapus</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- ==================== TAB 4: GALERI FOTO ==================== -->
            @elseif($tab === 'galleries')
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-lg font-extrabold mb-4">Upload Foto ke Galeri / Katalog</h2>
                    <form method="POST" action="{{ route('admin.galleries.store') }}" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Judul / Keterangan Foto</label>
                            <input type="text" name="title" required placeholder="cth: Upacara Hari Santri" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Kategori</label>
                            <select name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                                <option value="Kegiatan">Kegiatan</option>
                                <option value="Fasilitas">Fasilitas</option>
                                <option value="Prestasi">Prestasi</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Pilih Foto (maks 4MB)</label>
                            <input type="file" name="image" accept="image/*" required class="w-full text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">
                                <i class="fa-solid fa-cloud-arrow-up mr-1"></i> Upload Foto
                            </button>
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-lg font-extrabold mb-4">Koleksi Galeri ({{ $galleries->count() }})</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach($galleries as $g)
                        <div class="border rounded-xl overflow-hidden bg-slate-50">
                            <img src="{{ asset('storage/' . $g->image) }}" class="w-full h-36 object-cover">
                            <div class="p-3 flex items-center justify-between gap-2">
                                <div class="truncate">
                                    <div class="text-[10px] font-bold text-emerald-600 uppercase">{{ $g->category }}</div>
                                    <div class="text-xs font-bold truncate">{{ $g->title }}</div>
                                </div>
                                <form method="POST" action="{{ route('admin.galleries.destroy', $g) }}" onsubmit="return confirm('Hapus foto ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-500 hover:text-red-700 text-xs p-1"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </main>
    </div>

    <script>
        function openEditApp(app) {
            document.getElementById('editAppForm').action = '/admin/apps/' + app.id;
            document.getElementById('e_name').value = app.name;
            document.getElementById('e_url').value = app.url;
            document.getElementById('e_icon').value = app.icon;
            document.getElementById('e_desc').value = app.description || '';
            document.getElementById('e_badge').value = app.badge;
            document.getElementById('e_order').value = app.order;
            document.getElementById('e_active').checked = !!app.is_active;
            document.getElementById('editAppModal').classList.remove('hidden');
        }
    </script>
</body>
</html>