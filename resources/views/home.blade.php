<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings['school_name'] ?? 'Website Madrasah' }}</title>
    @if(!empty($settings['school_logo']))
        <link rel="icon" href="{{ asset('storage/' . $settings['school_logo']) }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
                    colors: {
                        primary: {
                            50: 'rgb(var(--c-50) / <alpha-value>)',
                            100: 'rgb(var(--c-100) / <alpha-value>)',
                            500: 'rgb(var(--c-500) / <alpha-value>)',
                            600: 'rgb(var(--c-600) / <alpha-value>)',
                            700: 'rgb(var(--c-700) / <alpha-value>)',
                            900: 'rgb(var(--c-900) / <alpha-value>)',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        :root, [data-theme="emerald"] {
            --c-50: 236 253 245; --c-100: 209 250 229; --c-500: 16 185 129;
            --c-600: 5 150 105;  --c-700: 4 120 87;    --c-900: 6 78 59;
        }
        [data-theme="navy"] {
            --c-50: 239 246 255; --c-100: 219 234 254; --c-500: 59 130 246;
            --c-600: 37 99 235;  --c-700: 29 78 216;   --c-900: 30 58 138;
        }
        [data-theme="amber"] {
            --c-50: 255 251 235; --c-100: 254 243 199; --c-500: 245 158 11;
            --c-600: 217 119 6;  --c-700: 180 83 9;    --c-900: 120 53 15;
        }
        [data-theme="teal"] {
            --c-50: 240 253 250; --c-100: 204 251 241; --c-500: 20 184 166;
            --c-600: 13 148 136; --c-700: 15 118 110;  --c-900: 19 78 74;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100 transition-colors duration-300" data-default-theme="{{ $settings['default_theme'] ?? 'emerald' }}">

    <!-- NAVBAR -->
    <nav class="sticky top-0 z-40 bg-white/85 dark:bg-slate-900/85 backdrop-blur-md border-b border-slate-200 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    @if(!empty($settings['school_logo']))
                        <img src="{{ asset('storage/' . $settings['school_logo']) }}" alt="Logo Madrasah" class="w-10 h-10 object-contain rounded-xl">
                    @else
                        <div class="w-10 h-10 rounded-xl bg-primary-600 text-white flex items-center justify-center shadow-lg shadow-primary-600/30">
                            <i class="fa-solid fa-mosque text-lg"></i>
                        </div>
                    @endif
                    <div>
                        <span class="font-extrabold text-lg tracking-tight block leading-none">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Portal Resmi Madrasah</span>
                    </div>
                </a>

                <div class="hidden md:flex items-center gap-7 text-sm font-semibold">
                    <a href="#beranda" class="hover:text-primary-600 transition">Beranda</a>
                    <a href="#portal" class="hover:text-primary-600 transition">Portal Aplikasi</a>
                    <a href="#profil" class="hover:text-primary-600 transition">Profil & Sejarah</a>
                    <a href="#berita" class="hover:text-primary-600 transition">Berita</a>
                    <a href="#galeri" class="hover:text-primary-600 transition">Galeri</a>
                    <a href="#kontak" class="hover:text-primary-600 transition">Kontak</a>
                    <a href="/admin" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white transition shadow-sm">
                        <i class="fa-solid fa-lock text-xs mr-1.5"></i>Admin
                    </a>
                </div>

                <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="md:hidden p-2 rounded-lg text-slate-600 dark:text-slate-300">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobileMenu" class="hidden md:hidden bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 px-4 py-3 space-y-2 text-sm font-semibold">
            <a href="#beranda" class="block py-2 hover:text-primary-600">Beranda</a>
            <a href="#portal" class="block py-2 hover:text-primary-600">Portal Aplikasi</a>
            <a href="#profil" class="block py-2 hover:text-primary-600">Profil & Sejarah</a>
            <a href="#berita" class="block py-2 hover:text-primary-600">Berita</a>
            <a href="#galeri" class="block py-2 hover:text-primary-600">Galeri</a>
            <a href="#kontak" class="block py-2 hover:text-primary-600">Kontak</a>
            <a href="/admin" class="block py-2 text-primary-600">Login Admin</a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section id="beranda" class="relative overflow-hidden bg-primary-900 text-white py-20 lg:py-28">
        @if(!empty($settings['hero_bg']))
            <img src="{{ asset('storage/' . $settings['hero_bg']) }}" alt="Background Madrasah"
                 class="absolute inset-0 w-full h-full object-cover blur-[1px] scale-105 opacity-60">
            <div class="absolute inset-0 bg-gradient-to-br from-primary-900/75 via-primary-900/50 to-primary-700/60"></div>
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-primary-900 via-primary-700 to-primary-600"></div>
            <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
        @endif

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-sm text-xs font-semibold tracking-wide mb-6 border border-white/20">
                    <i class="fa-solid fa-sparkles"></i> Pendidikan Modern Berbasis Nilai Islami
                </span>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight mb-6 drop-shadow">
                    {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}
                </h1>
                <p class="text-lg sm:text-xl text-primary-50/90 leading-relaxed mb-8">
                    {{ $settings['tagline'] ?? 'Mencetak Generasi Islami, Berprestasi, dan Melek Teknologi' }}
                </p>
                <div class="flex flex-wrap gap-4">
                    <a href="#portal" class="px-6 py-3.5 rounded-xl bg-white text-primary-700 font-bold shadow-lg hover:bg-primary-50 transition flex items-center gap-2">
                        <i class="fa-solid fa-grid-2"></i> Akses Portal Digital
                    </a>
                    <a href="#profil" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/25 font-semibold transition">
                        Tentang Madrasah
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- STATISTIK SINGKAT -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-10 relative z-20">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-lg shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-800 text-center">
                <div class="text-3xl font-extrabold text-primary-600">{{ $settings['stat_students'] ?? '255' }}+</div>
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-1 uppercase tracking-wider">Peserta Didik</div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-lg shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-800 text-center">
                <div class="text-3xl font-extrabold text-primary-600">{{ $settings['stat_teachers'] ?? '28' }}</div>
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-1 uppercase tracking-wider">Guru & Tendik</div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-lg shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-800 text-center">
                <div class="text-3xl font-extrabold text-primary-600">{{ $settings['stat_accred'] ?? 'A' }}</div>
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-1 uppercase tracking-wider">Akreditasi</div>
            </div>
            <div class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-lg shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-800 text-center">
                <div class="text-3xl font-extrabold text-primary-600">{{ $settings['stat_ekskul'] ?? '12' }}</div>
                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-1 uppercase tracking-wider">Ekstrakurikuler</div>
            </div>
        </div>
    </section>

    <!-- SAMBUTAN & PROFIL KEPALA MADRASAH (CENTERED) -->
    @if(!empty($settings['headmaster_name']) || !empty($settings['headmaster_photo']))
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-8 sm:p-10 shadow-sm border border-slate-200/80 dark:border-slate-800 flex flex-col items-center text-center">
            <span class="inline-block px-3.5 py-1 rounded-full bg-primary-50 dark:bg-primary-900/40 text-primary-600 dark:text-primary-500 text-xs font-bold uppercase tracking-wider mb-5">
                Kepala Madrasah
            </span>

            @if(!empty($settings['headmaster_photo']))
                <img src="{{ asset('storage/' . $settings['headmaster_photo']) }}" alt="Kepala Madrasah"
                     class="w-36 h-44 sm:w-40 sm:h-48 object-cover rounded-2xl border-4 border-primary-100 dark:border-primary-900 shadow-lg mb-4">
            @else
                <div class="w-36 h-44 rounded-2xl bg-primary-50 dark:bg-slate-800 flex items-center justify-center text-primary-500 text-5xl border-2 border-dashed border-primary-200 mb-4">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
            @endif

            <h2 class="text-lg sm:text-xl font-extrabold text-slate-800 dark:text-white">
                {{ $settings['headmaster_name'] ?? 'Kepala Madrasah' }}
            </h2>

            @if(!empty($settings['headmaster_nip']))
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-0.5">
                    NIP. {{ $settings['headmaster_nip'] }}
                </p>
            @endif

            @if(!empty($settings['headmaster_quote']))
                <p class="mt-4 max-w-2xl text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed italic">
                    "{{ $settings['headmaster_quote'] }}"
                </p>
            @endif
        </div>
    </section>
    @endif

    <!-- PORTAL APLIKASI TERPADU -->
    <section id="portal" class="py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="text-primary-600 font-bold text-sm uppercase tracking-wider">Layanan Terintegrasi</span>
            <h2 class="text-3xl font-extrabold mt-2">Portal Aplikasi Madrasah</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-2">Akses cepat ke seluruh sistem digital akademik, ujian, presensi, dan administrasi madrasah.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($apps as $app)
            <a href="{{ $app->url }}" target="{{ $app->url !== '#' ? '_blank' : '_self' }}"
               class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 hover:border-primary-500 hover:shadow-xl hover:shadow-primary-500/10 hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 rounded-xl bg-primary-50 dark:bg-primary-900/40 text-primary-600 dark:text-primary-500 flex items-center justify-center text-xl group-hover:bg-primary-600 group-hover:text-white transition">
                            <i class="{{ $app->icon }}"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $app->badge === 'Aktif' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400' : 'bg-amber-100 text-amber-700' }}">
                            {{ $app->badge }}
                        </span>
                    </div>
                    <h3 class="font-bold text-lg group-hover:text-primary-600 transition">{{ $app->name }}</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 leading-relaxed">{{ $app->description }}</p>
                </div>
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center text-xs font-bold text-primary-600">
                    Buka Aplikasi <i class="fa-solid fa-arrow-right ml-2 group-hover:translate-x-1 transition"></i>
                </div>
            </a>
            @endforeach
        </div>
    </section>

    <!-- PROFIL, VISI MISI & SEJARAH -->
    <section id="profil" class="py-20 bg-white dark:bg-slate-900/50 border-y border-slate-200/70 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12 items-start">
                <div>
                    <span class="text-primary-600 font-bold text-sm uppercase tracking-wider">Mengenal Lebih Dekat</span>
                    <h2 class="text-3xl font-extrabold mt-2 mb-6">Sejarah Singkat Madrasah</h2>
                    <div class="bg-slate-50 dark:bg-slate-900 p-7 rounded-2xl border border-slate-200/80 dark:border-slate-800 leading-relaxed text-slate-600 dark:text-slate-300 whitespace-pre-line">
                        {{ $settings['history'] ?? '' }}
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-primary-50/70 dark:bg-primary-900/20 p-7 rounded-2xl border border-primary-100 dark:border-primary-900/50">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-9 h-9 rounded-lg bg-primary-600 text-white flex items-center justify-center"><i class="fa-solid fa-bullseye"></i></div>
                            <h3 class="font-extrabold text-xl">Visi</h3>
                        </div>
                        <p class="text-slate-700 dark:text-slate-200 leading-relaxed">{{ $settings['vision'] ?? '' }}</p>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-900 p-7 rounded-2xl border border-slate-200/80 dark:border-slate-800">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-9 h-9 rounded-lg bg-primary-600 text-white flex items-center justify-center"><i class="fa-solid fa-list-check"></i></div>
                            <h3 class="font-extrabold text-xl">Misi</h3>
                        </div>
                        <ul class="space-y-2.5 text-slate-600 dark:text-slate-300 text-sm">
                            @foreach(explode("\n", $settings['mission'] ?? '') as $misi)
                                @if(trim($misi))
                                <li class="flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-primary-600 mt-1"></i>
                                    <span>{{ trim($misi) }}</span>
                                </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- BERITA & PENGUMUMAN -->
    <section id="berita" class="py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12 gap-4">
            <div>
                <span class="text-primary-600 font-bold text-sm uppercase tracking-wider">Informasi Terkini</span>
                <h2 class="text-3xl font-extrabold mt-2">Berita & Pengumuman</h2>
            </div>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($posts as $post)
            <article class="bg-white dark:bg-slate-900 rounded-2xl overflow-hidden border border-slate-200/80 dark:border-slate-800 hover:shadow-xl transition flex flex-col">
                <div class="h-48 bg-gradient-to-br from-primary-600 to-primary-900 relative overflow-hidden">
                    @if($post->image)
                        <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-white/30 text-5xl">
                            <i class="fa-solid fa-newspaper"></i>
                        </div>
                    @endif
                    <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-white/90 text-primary-700 text-xs font-bold shadow-sm">
                        {{ $post->category }}
                    </span>
                </div>
                <div class="p-6 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="text-xs text-slate-400 mb-2">
                            <i class="fa-regular fa-calendar mr-1"></i> {{ $post->created_at->format('d M Y') }}
                        </div>
                        <h3 class="font-bold text-lg leading-snug mb-2 hover:text-primary-600 transition">
                            <a href="{{ route('post.show', $post->slug) }}">{{ $post->title }}</a>
                        </h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 line-clamp-3">{{ Str::limit(strip_tags($post->content), 120) }}</p>
                    </div>
                    <a href="{{ route('post.show', $post->slug) }}" class="mt-4 inline-flex items-center text-xs font-bold text-primary-600 hover:underline">
                        Baca Selengkapnya <i class="fa-solid fa-arrow-right ml-1.5"></i>
                    </a>
                </div>
            </article>
            @empty
            <p class="text-slate-500 col-span-3 text-center py-8">Belum ada berita yang dipublikasikan.</p>
            @endforelse
        </div>
    </section>

    <!-- KATALOG / GALERI FOTO -->
    <section id="galeri" class="py-20 bg-white dark:bg-slate-900/50 border-t border-slate-200/70 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10 gap-4">
                <div>
                    <span class="text-primary-600 font-bold text-sm uppercase tracking-wider">Dokumentasi</span>
                    <h2 class="text-3xl font-extrabold mt-2">Galeri & Katalog Foto</h2>
                </div>
                <div class="flex flex-wrap gap-2" id="galleryFilters">
                    <button onclick="filterGallery('all', this)" class="filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-primary-600 text-white">Semua</button>
                    <button onclick="filterGallery('Kegiatan', this)" class="filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-800">Kegiatan</button>
                    <button onclick="filterGallery('Fasilitas', this)" class="filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-800">Fasilitas</button>
                    <button onclick="filterGallery('Prestasi', this)" class="filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-800">Prestasi</button>
                </div>
            </div>

            @if($galleries->count())
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($galleries as $item)
                <div data-cat="{{ $item->category }}" data-src="{{ asset('storage/' . $item->image) }}" data-title="{{ $item->title }}" onclick="openLightbox(this.dataset.src, this.dataset.title)"
                     class="gallery-item group relative aspect-square rounded-2xl overflow-hidden cursor-pointer bg-slate-200 dark:bg-slate-800">
                    <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->title }}" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition p-4 flex flex-col justify-end">
                        <span class="text-[10px] font-bold uppercase text-primary-100">{{ $item->category }}</span>
                        <h4 class="text-white font-bold text-sm">{{ $item->title }}</h4>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div class="text-center py-12 bg-slate-50 dark:bg-slate-900 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 text-slate-500">
                <i class="fa-regular fa-images text-3xl mb-2"></i>
                <p class="text-sm">Belum ada foto galeri. Upload melalui Panel Admin.</p>
            </div>
            @endif
        </div>
    </section>

    <!-- KONTAK & FOOTER -->
    <footer id="kontak" class="bg-slate-900 text-slate-300 pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-10 pb-12 border-b border-slate-800">
            <div>
                <h3 class="text-2xl font-extrabold text-white mb-4">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</h3>
                <p class="text-sm text-slate-400 mb-6 max-w-md">{{ $settings['tagline'] ?? '' }}</p>
                <div class="space-y-3 text-sm">
                    <p><i class="fa-solid fa-location-dot text-primary-500 w-6"></i> {{ $settings['address'] ?? '-' }}</p>
                    <p><i class="fa-solid fa-envelope text-primary-500 w-6"></i> {{ $settings['email'] ?? '-' }}</p>
                    <p>
                        <a href="https://wa.me/{{ $settings['phone'] ?? '' }}" target="_blank" class="inline-flex items-center gap-2 mt-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition">
                            <i class="fa-brands fa-whatsapp text-lg"></i> Hubungi via WhatsApp
                        </a>
                    </p>
                </div>
            </div>
            <div class="rounded-2xl overflow-hidden h-64 bg-slate-800 border border-slate-700">
                <iframe src="{{ $settings['maps_embed'] ?? '' }}" class="w-full h-full border-0" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
        <div class="text-center text-xs text-slate-500 mt-8">
            &copy; {{ date('Y') }} {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}. All rights reserved.
        </div>
    </footer>

    <!-- LIGHTBOX MODAL -->
    <div id="lightbox" onclick="this.classList.add('hidden')" class="hidden fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4">
        <div class="max-w-4xl w-full text-center" onclick="event.stopPropagation()">
            <img id="lightboxImg" src="" class="max-h-[80vh] mx-auto rounded-xl shadow-2xl">
            <p id="lightboxCaption" class="text-white font-semibold mt-4"></p>
            <button onclick="document.getElementById('lightbox').classList.add('hidden')" class="mt-3 px-4 py-1.5 rounded-lg bg-white/20 text-white text-xs">Tutup</button>
        </div>
    </div>

    <!-- FLOATING THEME SWITCHER -->
    <div class="fixed bottom-5 right-5 z-40">
        <div id="themePanel" class="hidden mb-3 p-4 rounded-2xl bg-white dark:bg-slate-900 shadow-2xl border border-slate-200 dark:border-slate-700 w-56">
            <div class="text-xs font-bold uppercase text-slate-400 mb-2.5">Pilih Warna Tema</div>
            <div class="grid grid-cols-4 gap-2 mb-4">
                <button onclick="setTheme('emerald')" title="Hijau Madrasah" class="h-8 rounded-lg bg-emerald-600 ring-2 ring-offset-2 ring-transparent hover:scale-105 transition"></button>
                <button onclick="setTheme('navy')" title="Biru Navy" class="h-8 rounded-lg bg-blue-600 ring-2 ring-offset-2 ring-transparent hover:scale-105 transition"></button>
                <button onclick="setTheme('amber')" title="Emas / Amber" class="h-8 rounded-lg bg-amber-500 ring-2 ring-offset-2 ring-transparent hover:scale-105 transition"></button>
                <button onclick="setTheme('teal')" title="Tosca / Teal" class="h-8 rounded-lg bg-teal-600 ring-2 ring-offset-2 ring-transparent hover:scale-105 transition"></button>
            </div>
            <button onclick="toggleDarkMode()" class="w-full py-2 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold flex items-center justify-center gap-2 hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                <i class="fa-solid fa-circle-half-stroke"></i> Ganti Terang / Gelap
            </button>
        </div>
        <button onclick="document.getElementById('themePanel').classList.toggle('hidden')"
                class="ml-auto w-12 h-12 rounded-full bg-primary-600 hover:bg-primary-700 text-white shadow-xl flex items-center justify-center transition hover:rotate-45">
            <i class="fa-solid fa-palette text-lg"></i>
        </button>
    </div>

    <script>
        const defaultTheme = document.body.dataset.defaultTheme || 'emerald';
        const savedTheme = localStorage.getItem('madrasah_theme') || defaultTheme;
        document.documentElement.setAttribute('data-theme', savedTheme);

        if (localStorage.getItem('madrasah_dark') === 'true') {
            document.documentElement.classList.add('dark');
        }

        function setTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('madrasah_theme', theme);
        }

        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('madrasah_dark', isDark);
        }

        function filterGallery(cat, btn) {
            document.querySelectorAll('.filter-btn').forEach(b => {
                b.className = 'filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-800';
            });
            btn.className = 'filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-primary-600 text-white';

            document.querySelectorAll('.gallery-item').forEach(item => {
                item.style.display = (cat === 'all' || item.dataset.cat === cat) ? 'block' : 'none';
            });
        }

        function openLightbox(src, title) {
            document.getElementById('lightboxImg').src = src;
            document.getElementById('lightboxCaption').innerText = title;
            document.getElementById('lightbox').classList.remove('hidden');
        }
    </script>
</body>
</html>