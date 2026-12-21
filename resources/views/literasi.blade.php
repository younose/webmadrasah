<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sudut Literasi - {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    <nav class="bg-emerald-900 text-white py-4 shadow sticky top-0 z-40">
        <div class="max-w-6xl mx-auto px-4 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @if(!empty($settings['school_logo']))
                    <img src="{{ asset('storage/' . $settings['school_logo']) }}" alt="Logo" class="h-9 w-9 object-contain bg-white rounded-lg p-1">
                @endif
                <div>
                    <div class="font-bold leading-tight">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</div>
                    <div class="text-xs text-emerald-300">Sudut Literasi & Karya Siswa</div>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="text-xs bg-amber-400 hover:bg-amber-300 text-emerald-950 px-3 py-2 rounded-lg font-bold transition">
                    <i class="fa-solid fa-pen-nib mr-1"></i> Tulis Karya
                </a>
                <a href="{{ route('home') }}" class="text-xs bg-emerald-800 hover:bg-emerald-700 px-3 py-2 rounded-lg font-semibold transition">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Beranda
                </a>
            </div>
        </div>
    </nav>

    <header class="bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white py-12 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <span class="inline-block px-3 py-1 bg-white/15 rounded-full text-xs font-semibold mb-3">
                <i class="fa-solid fa-book-open-reader mr-1"></i> Ruang Ekspresi & Literasi Madrasah
            </span>
            <h1 class="text-3xl md:text-4xl font-extrabold mb-3">Sudut Literasi</h1>
            <p class="text-sm md:text-base text-emerald-100 max-w-2xl mx-auto mb-6">
                Kumpulan karya tulis, puisi, cerpen, esai, dan resensi buku dari siswa serta guru {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}.
            </p>

            <form action="{{ route('literacy.index') }}" method="GET" class="max-w-lg mx-auto flex gap-2">
                <input type="hidden" name="kategori" value="{{ $category }}">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul karya atau nama penulis..." class="flex-1 rounded-xl px-4 py-2.5 text-slate-800 text-sm focus:outline-none">
                <button type="submit" class="bg-amber-400 hover:bg-amber-300 text-emerald-950 font-bold px-5 py-2.5 rounded-xl text-sm transition">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 py-8">
        <!-- Filter Kategori -->
        <div class="flex flex-wrap items-center gap-2 mb-8">
            @foreach(['Semua', 'Puisi', 'Cerpen', 'Artikel', 'Esai', 'Resensi Buku', 'Karya Lainnya'] as $cat)
                <a href="{{ route('literacy.index', ['kategori' => $cat, 'q' => $search]) }}"
                   class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $category === $cat ? 'bg-emerald-700 text-white shadow' : 'bg-white text-slate-600 border hover:bg-emerald-50' }}">
                    {{ $cat }}
                </a>
            @endforeach
        </div>

        <!-- Daftar Karya -->
        @if(count($literacies) > 0)
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($literacies as $item)
                    <a href="{{ route('literacy.show', $item['slug']) }}" class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col">
                        @if(!empty($item['cover_image']))
                            <img src="{{ asset('storage/' . $item['cover_image']) }}" alt="{{ $item['title'] }}" class="h-44 w-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <div class="h-44 w-full bg-gradient-to-br from-emerald-100 to-teal-50 flex items-center justify-center text-emerald-700/40 text-5xl">
                                <i class="fa-solid fa-feather-pointed"></i>
                            </div>
                        @endif
                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 rounded-full text-[11px] font-bold">{{ $item['category'] }}</span>
                                <span class="text-[11px] text-slate-400">{{ $item['created_at'] ?? '' }}</span>
                            </div>
                            <h2 class="font-bold text-lg text-slate-900 group-hover:text-emerald-700 transition line-clamp-2 mb-2">{{ $item['title'] }}</h2>
                            <p class="text-xs text-slate-600 line-clamp-3 mb-4 flex-1">{{ \Illuminate\Support\Str::limit(strip_tags($item['content']), 120) }}</p>
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-semibold text-slate-800">{{ $item['author_name'] }}</span>
                                    <span class="text-slate-400">· {{ $item['author_role'] }}</span>
                                </div>
                                <span class="text-emerald-700 font-bold group-hover:translate-x-1 transition">Baca →</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center">
                <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-2xl mx-auto mb-3">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <h3 class="font-bold text-slate-700 mb-1">Belum Ada Karya</h3>
                <p class="text-sm text-slate-500">Belum ada karya literasi di kategori ini. Siswa atau staf yang memiliki akun dapat mulai menulis melalui Panel Admin.</p>
            </div>
        @endif
    </main>

</body>
</html>
