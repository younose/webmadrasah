<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $item['title'] }} - Sudut Literasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('literacy.index') }}" class="text-sm font-bold text-emerald-700 hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Sudut Literasi
            </a>
            <span class="text-xs font-semibold text-slate-500">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</span>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto px-4 py-8 grid lg:grid-cols-3 gap-8">
        <article class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 p-6 md:p-10 shadow-sm">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full text-xs font-bold">{{ $item['category'] }}</span>
                <span class="text-xs text-slate-400"><i class="fa-regular fa-calendar mr-1"></i>{{ $item['created_at'] ?? '' }}</span>
            </div>

            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 leading-snug mb-4">{{ $item['title'] }}</h1>

            <div class="flex items-center gap-3 pb-6 mb-6 border-b border-slate-100">
                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-pen-nib"></i>
                </div>
                <div>
                    <div class="font-bold text-sm text-slate-900">{{ $item['author_name'] }}</div>
                    <div class="text-xs text-slate-500">{{ $item['author_role'] }}</div>
                </div>
            </div>

            @if(!empty($item['cover_image']))
                <img src="{{ asset('storage/' . $item['cover_image']) }}" alt="{{ $item['title'] }}" class="w-full max-h-96 object-cover rounded-2xl mb-6">
            @endif

            <div class="prose max-w-none text-slate-700 leading-relaxed whitespace-pre-line {{ ($item['category'] ?? '') === 'Puisi' ? 'italic text-center text-base md:text-lg py-4' : 'text-sm md:text-base' }}">
                {{ $item['content'] }}
            </div>
        </article>

        <aside class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <h3 class="font-bold text-slate-900 mb-4 pb-2 border-b">Karya Terbaru Lainnya</h3>
                <div class="space-y-3">
                    @forelse($recent as $r)
                        <a href="{{ route('literacy.show', $r['slug']) }}" class="block group">
                            <span class="text-[10px] font-bold text-emerald-700 uppercase">{{ $r['category'] }}</span>
                            <div class="text-sm font-semibold text-slate-800 group-hover:text-emerald-700 line-clamp-2">{{ $r['title'] }}</div>
                            <div class="text-xs text-slate-400">{{ $r['author_name'] }}</div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada karya lainnya.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </main>

</body>
</html>
