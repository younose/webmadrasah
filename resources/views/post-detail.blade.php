<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $post->title }} - {{ $settings['school_name'] ?? 'Madrasah' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-800 font-['Plus_Jakarta_Sans']">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="font-extrabold text-emerald-700 flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
            </a>
            <span class="text-sm font-bold text-slate-500">{{ $settings['school_name'] ?? '' }}</span>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto px-4 py-10 grid lg:grid-cols-3 gap-8">
        <article class="lg:col-span-2 bg-white p-6 sm:p-8 rounded-2xl shadow-sm border border-slate-200">
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">{{ $post->category }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold mt-3 mb-2">{{ $post->title }}</h1>
            <p class="text-xs text-slate-400 mb-6"><i class="fa-regular fa-calendar mr-1"></i> {{ $post->created_at->format('d F Y') }}</p>

            @if($post->image)
                <img src="{{ asset('storage/' . $post->image) }}" class="w-full rounded-xl mb-6 object-cover max-h-96">
            @endif

            <div class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $post->content }}</div>
        </article>

        <aside class="space-y-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="font-bold text-base mb-4 border-b pb-2">Berita Lainnya</h3>
                <div class="space-y-4">
                    @forelse($recentPosts as $recent)
                    <a href="{{ route('post.show', $recent->slug) }}" class="block group">
                        <h4 class="font-semibold text-sm group-hover:text-emerald-600 transition">{{ $recent->title }}</h4>
                        <span class="text-xs text-slate-400">{{ $recent->created_at->format('d M Y') }}</span>
                    </a>
                    @empty
                    <p class="text-xs text-slate-400">Belum ada berita lainnya.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </main>

</body>
</html>