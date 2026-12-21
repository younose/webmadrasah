<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">

    <!-- Navbar -->
    <nav class="bg-white/95 backdrop-blur sticky top-0 z-40 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @if(!empty($settings['school_logo']))
                    <img src="{{ asset('storage/' . $settings['school_logo']) }}" alt="Logo" class="h-10 w-10 object-contain">
                @else
                    <div class="h-10 w-10 rounded-xl bg-emerald-700 text-white flex items-center justify-center font-bold">MU</div>
                @endif
                <div>
                    <div class="font-bold text-slate-900 leading-tight">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</div>
                    <div class="text-xs text-slate-500">Portal Resmi Madrasah</div>
                </div>
            </a>

            <div class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                <a href="#beranda" class="hover:text-emerald-700">Beranda</a>
                <a href="#portal" class="hover:text-emerald-700">Portal Aplikasi</a>
                <a href="#profil" class="hover:text-emerald-700">Profil & Sejarah</a>
                <a href="#berita" class="hover:text-emerald-700">Berita</a>
                <a href="{{ route('literacy.index') }}" class="hover:text-emerald-700">Sudut Literasi</a>
                <a href="#galeri" class="hover:text-emerald-700">Galeri</a>
                <a href="#kontak" class="hover:text-emerald-700">Kontak</a>
                <a href="{{ route('ppdb.show') }}" class="text-emerald-700 font-bold hover:underline">PPDB Online</a>
            @if(!empty($settings['graduation_open_at']))
                <a href="{{ route('graduation.show') }}" class="text-amber-600 font-bold hover:underline">Kelulusan</a>
            @endif
                <a href="{{ route('login') }}" class="bg-emerald-700 hover:bg-emerald-800 text-white px-4 py-2 rounded-xl text-xs font-semibold">
                    <i class="fa-solid fa-lock mr-1"></i> Admin
                </a>
            </div>

            <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="md:hidden p-2 text-slate-600">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
        </div>

        <!-- Mobile Menu -->
        <div id="mobileMenu" class="hidden md:hidden bg-white border-t px-4 py-3 space-y-2 text-sm">
            <a href="#beranda" class="block py-1">Beranda</a>
            <a href="#portal" class="block py-1">Portal Aplikasi</a>
            <a href="#profil" class="block py-1">Profil & Sejarah</a>
            <a href="#berita" class="block py-1">Berita</a>
            <a href="{{ route('literacy.index') }}" class="block py-1">Sudut Literasi</a>
            <a href="#galeri" class="block py-1">Galeri</a>
            <a href="#kontak" class="block py-1">Kontak</a>
            <a href="{{ route('ppdb.show') }}" class="block py-1 text-emerald-700 font-bold">PPDB Online</a>
        @if(!empty($settings['graduation_open_at']))
                <a href="{{ route('graduation.show') }}" class="block py-1 text-amber-600 font-bold">Kelulusan</a>
        @endif

            <a href="{{ route('login') }}" class="inline-block bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-semibold mt-2">Login Admin</a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section id="beranda" class="relative bg-emerald-900 text-white overflow-hidden">
        @if(!empty($settings['hero_bg']))
            <img src="{{ asset('storage/' . $settings['hero_bg']) }}" alt="Background Madrasah"
                 class="absolute inset-0 w-full h-full object-cover blur-[1px] scale-105 opacity-60">
            <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/75 via-emerald-900/50 to-emerald-800/60"></div>
        @endif

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 pb-28">
            <span class="inline-block px-3 py-1 rounded-full bg-white/15 backdrop-blur text-xs font-medium mb-4">
                Pendidikan Modern Berbasis Nilai Islami
            </span>
            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-3">
                {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}
            </h1>
            <p class="text-emerald-100 text-lg max-w-2xl mb-8">
                {{ $settings['tagline'] ?? 'Madrasahku Hebat, Pesantrenku Keren' }}
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('ppdb.show') }}" class="bg-amber-400 hover:bg-amber-300 text-emerald-950 font-extrabold px-6 py-3 rounded-xl shadow transition">
                <i class="fa-solid fa-user-plus mr-1"></i> Daftar Siswa Baru (PPDB)
                </a>

                <a href="#portal" class="bg-white text-emerald-900 font-bold px-6 py-3 rounded-xl shadow hover:bg-emerald-50 transition">
                    Akses Portal Digital
                </a>
                <a href="#profil" class="bg-emerald-800/70 backdrop-blur border border-white/20 text-white font-semibold px-6 py-3 rounded-xl hover:bg-emerald-800 transition">
                    Tentang Madrasah
                </a>
            </div>
        </div>
    </section>

    <!-- 4 KARTU STATISTIK INTERAKTIF (BISA DIKLIK) -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-14 relative z-10">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <!-- Kartu 1: Peserta Didik -->
            <button onclick="openModal('modalStudents')" class="bg-white rounded-2xl shadow-md p-6 text-center hover:-translate-y-1 hover:shadow-lg transition group cursor-pointer border border-slate-100">
                <div class="text-3xl font-extrabold text-emerald-700">{{ $settings['stat_students'] ?? count($students) }}</div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Peserta Didik</div>
                <div class="text-[11px] text-emerald-600 mt-2 opacity-80 group-hover:opacity-100">
                    <i class="fa-solid fa-eye mr-1"></i> Lihat per Kelas
                </div>
            </button>

            <!-- Kartu 2: Guru & Tendik -->
            <button onclick="openModal('modalTeachers')" class="bg-white rounded-2xl shadow-md p-6 text-center hover:-translate-y-1 hover:shadow-lg transition group cursor-pointer border border-slate-100">
                <div class="text-3xl font-extrabold text-emerald-700">{{ $settings['stat_teachers'] ?? count($teachers) }}</div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Guru & Tendik</div>
                <div class="text-[11px] text-emerald-600 mt-2 opacity-80 group-hover:opacity-100">
                    <i class="fa-solid fa-eye mr-1"></i> Lihat Daftar Guru
                </div>
            </button>

            <!-- Kartu 3: Akreditasi -->
            <button onclick="openModal('modalAccred')" class="bg-white rounded-2xl shadow-md p-6 text-center hover:-translate-y-1 hover:shadow-lg transition group cursor-pointer border border-slate-100">
                <div class="text-3xl font-extrabold text-emerald-700">{{ $settings['stat_accred'] ?? 'A' }}</div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Akreditasi</div>
                <div class="text-[11px] text-emerald-600 mt-2 opacity-80 group-hover:opacity-100">
                    <i class="fa-solid fa-certificate mr-1"></i> Lihat Sertifikat
                </div>
            </button>

            <!-- Kartu 4: Ekstrakurikuler -->
            <button onclick="openModal('modalEkskul')" class="bg-white rounded-2xl shadow-md p-6 text-center hover:-translate-y-1 hover:shadow-lg transition group cursor-pointer border border-slate-100">
                <div class="text-3xl font-extrabold text-emerald-700">{{ $settings['stat_ekskul'] ?? count($extracurriculars) }}</div>
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mt-1">Ekstrakurikuler</div>
                <div class="text-[11px] text-emerald-600 mt-2 opacity-80 group-hover:opacity-100">
                    <i class="fa-solid fa-eye mr-1"></i> Lihat Pembina
                </div>
            </button>
        </div>
    </section>

    <!-- KEPALA MADRASAH -->
    @if(!empty($settings['headmaster_name']))
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 md:p-10 text-center">
            <span class="text-xs font-bold text-emerald-700 uppercase tracking-widest">Kepala Madrasah</span>
            @if(!empty($settings['headmaster_photo']))
                <img src="{{ asset('storage/' . $settings['headmaster_photo']) }}" alt="Kepala Madrasah" class="w-32 h-32 rounded-full object-cover mx-auto my-4 border-4 border-emerald-100 shadow">
            @endif
            <h2 class="text-2xl font-bold text-slate-900">{{ $settings['headmaster_name'] }}</h2>
            @if(!empty($settings['headmaster_nip']))
                <p class="text-xs text-slate-500 mb-4">{{ $settings['headmaster_nip'] }}</p>
            @endif
            <p class="text-slate-600 italic max-w-2xl mx-auto leading-relaxed">"{{ $settings['headmaster_quote'] ?? '' }}"</p>
        </div>
    </section>
    @endif

    <!-- PORTAL APLIKASI -->
    <section id="portal" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center mb-10">
            <h2 class="text-2xl md:text-3xl font-bold">Portal Aplikasi Madrasah</h2>
            <p class="text-slate-500 text-sm mt-1">Akses cepat layanan akademik dan administrasi madrasah</p>
        </div>
        <div class="grid md:grid-cols-3 gap-5">
            @foreach($apps as $app)
                <a href="{{ $app->url }}" target="_blank" class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 hover:border-emerald-400 hover:shadow-md transition flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl flex-shrink-0">
                        @php $appDomain = parse_url($app->url, PHP_URL_HOST); @endphp
@if($appDomain)
        <img src="https://www.google.com/s2/favicons?domain={{ $appDomain }}&sz=128"
         alt="{{ $app->name }}"
         class="w-7 h-7 object-contain rounded"
         onload="if(this.naturalWidth <= 16){this.style.display='none'; this.nextElementSibling.style.display='inline-block';}"
         onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
    <i class="{{ $app->icon ?: 'fa-solid fa-globe' }} text-xl" style="display:none;"></i>
@else
    <i class="{{ $app->icon ?: 'fa-solid fa-globe' }} text-xl"></i>
@endif

                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">{{ $app->badge }}</span>
                        <h3 class="font-bold text-slate-900 mt-1">{{ $app->name }}</h3>
                        <p class="text-xs text-slate-500 mt-1">{{ $app->description }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <!-- PROFIL & SEJARAH -->
    <section id="profil" class="bg-white py-16 border-y border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-8">
            <div class="space-y-4">
                <h2 class="text-2xl font-bold text-emerald-900">Visi & Misi</h2>
                <div class="p-5 bg-emerald-50 rounded-2xl">
                    <h3 class="font-bold text-emerald-800 text-sm uppercase mb-1">Visi</h3>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $settings['vision'] ?? '-' }}</p>
                </div>
                <div class="p-5 bg-slate-50 rounded-2xl">
                    <h3 class="font-bold text-slate-800 text-sm uppercase mb-1">Misi</h3>
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $settings['mission'] ?? '-' }}</p>
                </div>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-emerald-900 mb-4">Sejarah Singkat</h2>
                <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $settings['history'] ?? '-' }}</p>
            </div>
        </div>
    </section>

    <!-- BERITA -->
    @if($posts->count())
    <section id="berita" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h2 class="text-2xl md:text-3xl font-bold text-center mb-10">Berita & Informasi Terbaru</h2>
        <div class="grid md:grid-cols-3 gap-6">
            @foreach($posts as $post)
                <a href="{{ route('post.show', $post->slug) }}" class="bg-white rounded-2xl overflow-hidden shadow-sm border border-slate-100 hover:shadow-md transition">
                    @if($post->image)
                        <img src="{{ asset('storage/' . $post->image) }}" class="w-full h-44 object-cover">
                    @endif
                    <div class="p-5">
                        <span class="text-xs font-semibold text-emerald-700">{{ $post->category }}</span>
                        <h3 class="font-bold text-slate-900 mt-1 line-clamp-2">{{ $post->title }}</h3>
                        <p class="text-xs text-slate-500 mt-2">{{ $post->created_at->format('d M Y') }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <!-- GALERI -->
    @if($galleries->count())
    <section id="galeri" class="bg-white py-16 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl md:text-3xl font-bold text-center mb-10">Galeri Kegiatan</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                @foreach($galleries as $g)
                    <div onclick="openLightbox(this.dataset.src, this.dataset.title)"
                         data-src="{{ asset('storage/' . $g->image) }}"
                         data-title="{{ $g->title }}"
                         class="rounded-2xl overflow-hidden shadow-sm group relative cursor-pointer">
                        <img src="{{ asset('storage/' . $g->image) }}" alt="{{ $g->title }}" class="w-full h-44 object-cover group-hover:scale-105 transition">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-3">
                            <p class="text-white text-xs font-medium">{{ $g->title }}</p>
                        </div>
                    </div>
                @endforeach

            </div>
        </div>
    </section>
    @endif

    <!-- FOOTER / KONTAK -->
    <footer id="kontak" class="bg-emerald-950 text-emerald-100 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-8 text-sm">
            <div>
                <h3 class="font-bold text-lg text-white mb-2">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</h3>
                <p class="text-emerald-300 mb-4">{{ $settings['address'] ?? '' }}</p>
                <p><i class="fa-solid fa-phone mr-2"></i> {{ $settings['phone'] ?? '-' }}</p>
                <p class="mt-1"><i class="fa-solid fa-envelope mr-2"></i> {{ $settings['email'] ?? '-' }}</p>
            </div>
            <div class="md:text-right flex flex-col justify-end">
                <p class="text-xs text-emerald-400">&copy; {{ date('Y') }} {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- ==================== MODAL 1: PESERTA DIDIK PER KELAS ==================== -->
    <div id="modalStudents" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="p-5 border-b flex items-center justify-between bg-emerald-50">
                <h3 class="font-bold text-lg text-emerald-900"><i class="fa-solid fa-user-graduate mr-2"></i>Daftar Peserta Didik per Kelas</h3>
                <button onclick="closeModal('modalStudents')" class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto space-y-4">
                @if(count($studentsByClass) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach(array_keys($studentsByClass) as $idx => $kelas)
                            <button onclick="showClassTab('kelas-{{ $idx }}', this)"
                                    class="class-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $idx === 0 ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-slate-100 text-slate-700 hover:bg-emerald-100' }}">
                                {{ $kelas }} ({{ count($studentsByClass[$kelas]) }})
                            </button>
                        @endforeach
                    </div>

                    @foreach($studentsByClass as $kelas => $list)
                        @php $idx = array_search($kelas, array_keys($studentsByClass)); @endphp
                        <div id="kelas-{{ $idx }}" class="class-tab-content {{ $idx === 0 ? '' : 'hidden' }}">
                            <table class="w-full text-sm text-left border rounded-xl overflow-hidden">
                                <thead class="bg-slate-100 text-slate-600">
                                    <tr>
                                        <th class="p-2.5 w-12">No</th>
                                        <th class="p-2.5">Nama Peserta Didik</th>
                                        <th class="p-2.5">Kelas</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    @foreach($list as $no => $s)
                                        <tr>
                                            <td class="p-2.5 text-slate-500">{{ $no + 1 }}</td>
                                            <td class="p-2.5 font-medium">{{ $s['name'] }}</td>
                                            <td class="p-2.5 text-emerald-700 font-semibold">{{ $kelas }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                @else
                    <p class="text-center text-slate-400 py-8">Data peserta didik belum diinput oleh admin.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ==================== MODAL 2: GURU & TENDIK ==================== -->
    <div id="modalTeachers" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="p-5 border-b flex items-center justify-between bg-emerald-50">
                <h3 class="font-bold text-lg text-emerald-900"><i class="fa-solid fa-chalkboard-user mr-2"></i>Daftar Guru & Tenaga Kependidikan</h3>
                <button onclick="closeModal('modalTeachers')" class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto">
                @if(count($teachers) > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th class="p-3">No</th>
                                    <th class="p-3">Nama</th>
                                    <th class="p-3">Mapel / Jabatan</th>
                                    <th class="p-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($teachers as $no => $t)
                                    <tr>
                                        <td class="p-3 text-slate-500">{{ $no + 1 }}</td>
                                        <td class="p-3 font-semibold">{{ $t['name'] }}</td>
                                        <td class="p-3">{{ $t['subject'] ?: $t['type'] }}</td>
                                        <td class="p-3">
                                            @if(!empty($t['homeroom_class']))
                                                <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-xs font-semibold">
                                                    Wali Kelas {{ $t['homeroom_class'] }}
                                                </span>
                                            @else
                                                <span class="text-xs text-slate-500">{{ $t['type'] }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-slate-400 py-8">Data guru & tendik belum diinput oleh admin.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ==================== MODAL 3: SERTIFIKAT AKREDITASI ==================== -->
    <div id="modalAccred" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="p-5 border-b flex items-center justify-between bg-emerald-50">
                <h3 class="font-bold text-lg text-emerald-900"><i class="fa-solid fa-award mr-2"></i>Sertifikat Akreditasi ({{ $settings['stat_accred'] ?? 'A' }})</h3>
                <button onclick="closeModal('modalAccred')" class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto text-center space-y-4">
                @if(!empty($settings['accreditation_desc']))
                    <p class="text-sm font-medium text-slate-700">{{ $settings['accreditation_desc'] }}</p>
                @endif

                @if(!empty($settings['accreditation_file']))
                    @php
                        $fileUrl = asset('storage/' . $settings['accreditation_file']);
                        $isPdf = str_ends_with(strtolower($settings['accreditation_file']), '.pdf');
                    @endphp

                    @if($isPdf)
                        <iframe src="{{ $fileUrl }}" class="w-full h-[55vh] rounded-xl border"></iframe>
                    @else
                        <img src="{{ $fileUrl }}" alt="Sertifikat Akreditasi" class="max-h-[55vh] mx-auto rounded-xl border shadow-sm">
                    @endif

                    <div>
                        <a href="{{ $fileUrl }}" target="_blank" download class="inline-flex items-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                            <i class="fa-solid fa-download"></i> Unduh Sertifikat
                        </a>
                    </div>
                @else
                    <p class="text-slate-400 py-8">File sertifikat akreditasi belum diunggah oleh admin.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ==================== MODAL 4: EKSTRAKURIKULER ==================== -->
    <div id="modalEkskul" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="p-5 border-b flex items-center justify-between bg-emerald-50">
                <h3 class="font-bold text-lg text-emerald-900"><i class="fa-solid fa-futbol mr-2"></i>Daftar Ekstrakurikuler & Pembina</h3>
                <button onclick="closeModal('modalEkskul')" class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto">
                @if(count($extracurriculars) > 0)
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($extracurriculars as $e)
                            <div class="p-4 border rounded-xl bg-slate-50">
                                <h4 class="font-bold text-emerald-900">{{ $e['name'] }}</h4>
                                <p class="text-sm text-slate-600 mt-1"><i class="fa-solid fa-user-tie text-emerald-700 mr-1.5"></i> Pembina: <span class="font-medium">{{ $e['coach'] }}</span></p>
                                @if(!empty($e['schedule']))
                                    <p class="text-xs text-slate-500 mt-1"><i class="fa-regular fa-clock mr-1.5"></i> {{ $e['schedule'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-center text-slate-400 py-8">Data ekstrakurikuler belum diinput oleh admin.</p>
                @endif
            </div>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        function closeModal(id) {
            document.getElementById(id).classList.add('hidden');
            document.body.style.overflow = '';
        }
        function showClassTab(tabId, btn) {
            document.querySelectorAll('.class-tab-content').forEach(el => el.classList.add('hidden'));
            document.getElementById(tabId).classList.remove('hidden');
            document.querySelectorAll('.class-tab-btn').forEach(b => {
                b.classList.remove('bg-emerald-700', 'text-white', 'border-emerald-700');
                b.classList.add('bg-slate-100', 'text-slate-700');
            });
            btn.classList.remove('bg-slate-100', 'text-slate-700');
            btn.classList.add('bg-emerald-700', 'text-white', 'border-emerald-700');
        }

         function openLightbox(src, title) {
            window.open(src, '_blank');
        }

    </script>

        <!-- Tombol Melayang Maskot AI (EMA & EMU) -->
    <a href="{{ route('ema-emu.index') }}"
       class="fixed bottom-5 right-5 z-50 flex items-center gap-2.5 bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-3 rounded-full shadow-lg shadow-emerald-900/30 transition hover:scale-105 group">
        <span class="relative flex h-3 w-3">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-200 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-3 w-3 bg-white"></span>
        </span>
        <i class="fa-solid fa-robot text-lg"></i>
        <span class="text-xs sm:text-sm font-bold">Tanya EMA / EMU</span>
    </a>

</body>
</html>
