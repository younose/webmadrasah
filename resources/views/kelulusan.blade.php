<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman Kelulusan - {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
</head>
<body class="bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900 text-white font-sans antialiased min-h-screen flex flex-col">

    <nav class="border-b border-white/10 py-4">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @if(!empty($settings['school_logo']))
                    <img src="{{ asset('storage/' . $settings['school_logo']) }}" alt="Logo" class="h-10 w-10 object-contain bg-white rounded-xl p-1">
                @endif
                <div>
                    <div class="font-bold leading-tight">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</div>
                    <div class="text-xs text-emerald-300">Portal Kelulusan Kelas XII {{ $settings['graduation_year'] ?? '' }}</div>
                </div>
            </a>
            <a href="{{ route('home') }}" class="text-xs bg-white/10 hover:bg-white/20 px-3 py-2 rounded-lg font-semibold transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Beranda
            </a>
        </div>
    </nav>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-xl">

            @if(!$isOpen)
                <!-- BELUM DIBUKA / COUNTDOWN -->
                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-8 text-center shadow-2xl">
                    <div class="w-16 h-16 rounded-2xl bg-amber-400/20 text-amber-300 flex items-center justify-center text-3xl mx-auto mb-4">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <h1 class="text-2xl md:text-3xl font-extrabold mb-2">Pengumuman Kelulusan</h1>
                    <p class="text-sm text-emerald-200 mb-6">
                        @if($openAt)
                            Pengumuman kelulusan kelas XII akan dibuka otomatis pada:<br>
                            <strong class="text-white">{{ \Carbon\Carbon::parse($openAt)->format('d M Y, H:i') }} WIB</strong>
                        @else
                            Jadwal pengumuman kelulusan belum ditetapkan oleh panitia madrasah.
                        @endif
                    </p>

                    @if($openAt)
                        <div id="countdown" class="grid grid-cols-4 gap-3 max-w-md mx-auto mb-6">
                            <div class="bg-black/30 rounded-2xl p-3">
                                <div id="cd-days" class="text-2xl md:text-3xl font-black text-amber-300">00</div>
                                <div class="text-[11px] text-emerald-200 uppercase">Hari</div>
                            </div>
                            <div class="bg-black/30 rounded-2xl p-3">
                                <div id="cd-hours" class="text-2xl md:text-3xl font-black text-amber-300">00</div>
                                <div class="text-[11px] text-emerald-200 uppercase">Jam</div>
                            </div>
                            <div class="bg-black/30 rounded-2xl p-3">
                                <div id="cd-mins" class="text-2xl md:text-3xl font-black text-amber-300">00</div>
                                <div class="text-[11px] text-emerald-200 uppercase">Menit</div>
                            </div>
                            <div class="bg-black/30 rounded-2xl p-3">
                                <div id="cd-secs" class="text-2xl md:text-3xl font-black text-amber-300">00</div>
                                <div class="text-[11px] text-emerald-200 uppercase">Detik</div>
                            </div>
                        </div>
                        <script>
                            const targetTime = new Date("{{ \Carbon\Carbon::parse($openAt)->toIso8601String() }}").getTime();
                            const timer = setInterval(() => {
                                const diff = targetTime - new Date().getTime();
                                if (diff <= 0) {
                                    clearInterval(timer);
                                    location.reload();
                                    return;
                                }
                                document.getElementById('cd-days').innerText = String(Math.floor(diff / 86400000)).padStart(2, '0');
                                document.getElementById('cd-hours').innerText = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
                                document.getElementById('cd-mins').innerText = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                                document.getElementById('cd-secs').innerText = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                            }, 1000);
                        </script>
                    @endif
                </div>

            @elseif($result)
                <!-- HASIL KELULUSAN -->
                @if(($result['status'] ?? '') === 'LULUS')
                    <div class="bg-white text-slate-800 rounded-3xl p-8 shadow-2xl text-center relative overflow-hidden">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold mb-4">
                            <i class="fa-solid fa-circle-check"></i> DINYATAKAN LULUS
                        </div>
                        <h1 class="text-2xl md:text-3xl font-black text-emerald-900 mb-1">Selamat & Sukses!</h1>
                        <p class="text-xs text-slate-500 mb-6">Tahun Pelajaran {{ $settings['graduation_year'] ?? date('Y') }}</p>

                        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-left space-y-2 mb-6 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Nama Lengkap</span>
                                <span class="font-bold text-slate-900 text-right">{{ $result['name'] }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">NISN</span>
                                <span class="font-mono font-bold text-slate-900">{{ $result['nisn'] }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Kelas</span>
                                <span class="font-bold text-emerald-700">{{ $result['class_name'] }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Status</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-xs font-bold">LULUS</span>
                            </div>
                        </div>

                        @if(!empty($settings['graduation_message']))
                            <p class="text-xs text-slate-600 italic mb-6">"{{ $settings['graduation_message'] }}"</p>
                        @endif

                        <div class="flex flex-col sm:flex-row gap-3 justify-center">
                            @if(!empty($result['skl_file']))
                                <a href="{{ route('graduation.skl', $result['nisn']) }}" class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-6 py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-file-arrow-down"></i> Download SKL (PDF)
                                </a>
                            @else
                                <span class="bg-slate-100 text-slate-500 text-xs font-semibold px-5 py-3 rounded-xl">
                                    File SKL belum diunggah, silakan hubungi TU Madrasah.
                                </span>
                            @endif
                            <a href="{{ route('graduation.show') }}" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold px-5 py-3 rounded-xl text-sm transition">
                                Cek NISN Lain
                            </a>
                        </div>
                    </div>

                    <script>
                        // Efek animasi confetti meriah saat lulus
                        window.addEventListener('load', () => {
                            const end = Date.now() + 3000;
                            (function frame() {
                                confetti({ particleCount: 4, angle: 60, spread: 55, origin: { x: 0 } });
                                confetti({ particleCount: 4, angle: 120, spread: 55, origin: { x: 1 } });
                                if (Date.now() < end) requestAnimationFrame(frame);
                            }());
                        });
                    </script>
                @else
                    <div class="bg-white text-slate-800 rounded-3xl p-8 shadow-2xl text-center">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold mb-4">
                            <i class="fa-solid fa-circle-info"></i> PENGUMUMAN DITUNDA
                        </div>
                        <h2 class="text-xl font-bold text-slate-900 mb-2">{{ $result['name'] }}</h2>
                        <p class="text-sm text-slate-600 mb-6">
                            NISN: <strong class="font-mono">{{ $result['nisn'] }}</strong> ({{ $result['class_name'] }})<br><br>
                            Status kelulusan Anda saat ini masih <strong>ditunda</strong>. Silakan segera menghubungi Wali Kelas atau bagian Tata Usaha Madrasah untuk informasi lebih lanjut.
                        </p>
                        <a href="{{ route('graduation.show') }}" class="inline-block bg-slate-800 hover:bg-slate-900 text-white font-semibold px-6 py-2.5 rounded-xl text-sm">
                            Kembali
                        </a>
                    </div>
                @endif

            @else
                <!-- FORM INPUT NISN -->
                <div class="bg-white text-slate-800 rounded-3xl p-8 shadow-2xl">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-3xl mx-auto mb-3">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <h1 class="text-2xl font-extrabold text-slate-900">Cek Kelulusan Kelas XII</h1>
                        <p class="text-sm text-slate-500 mt-1">Masukkan NISN Anda untuk melihat status kelulusan & mengunduh SKL.</p>
                    </div>

                    @if($errors->any())
                        <div class="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm text-center">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('graduation.check') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-semibold mb-1.5 text-slate-700">Nomor Induk Siswa Nasional (NISN)</label>
                            <input type="text" name="nisn" value="{{ old('nisn') }}" required autofocus placeholder="Masukkan 10 digit NISN..." class="w-full border-2 border-slate-200 focus:border-emerald-600 focus:outline-none rounded-xl px-4 py-3 text-center font-mono text-lg tracking-widest">
                        </div>
                        <button type="submit" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-3.5 rounded-xl shadow-lg transition">
                            <i class="fa-solid fa-magnifying-glass mr-1"></i> Lihat Pengumuman
                        </button>
                    </form>
                </div>
            @endif

        </div>
    </main>

</body>
</html>
