<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPDB Online - {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen">

    <nav class="bg-emerald-900 text-white py-4 shadow">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @if(!empty($settings['school_logo']))
                    <img src="{{ asset('storage/' . $settings['school_logo']) }}" alt="Logo" class="h-9 w-9 object-contain bg-white rounded-lg p-1">
                @endif
                <div>
                    <div class="font-bold leading-tight">{{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</div>
                    <div class="text-xs text-emerald-300">Pendaftaran Peserta Didik Baru (PPDB)</div>
                </div>
            </a>
            <a href="{{ route('home') }}" class="text-xs bg-emerald-800 hover:bg-emerald-700 px-3 py-2 rounded-lg font-semibold">
                <i class="fa-solid fa-arrow-left mr-1"></i> Beranda
            </a>
        </div>
    </nav>

    <main class="max-w-3xl mx-auto px-4 py-8">
        @if(session('success'))
            <div class="mb-6 p-5 rounded-2xl bg-emerald-100 border border-emerald-300 text-emerald-900 flex items-start gap-3 shadow-sm">
                <i class="fa-solid fa-circle-check text-xl text-emerald-700 mt-0.5"></i>
                <div>
                    <div class="font-bold">Pendaftaran Berhasil!</div>
                    <p class="text-sm mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-red-100 border border-red-300 text-red-800 text-sm">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!$isOpen)
            <div class="bg-white rounded-3xl shadow-sm p-8 text-center border border-slate-200">
                <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Pendaftaran Saat Ini Ditutup</h1>
                <p class="text-sm text-slate-600 max-w-md mx-auto">
                    @if(!empty($settings['ppdb_start']) && !empty($settings['ppdb_end']))
                        Jadwal pendaftaran dibuka mulai
                        <strong>{{ \Carbon\Carbon::parse($settings['ppdb_start'])->format('d M Y H:i') }}</strong>
                        sampai
                        <strong>{{ \Carbon\Carbon::parse($settings['ppdb_end'])->format('d M Y H:i') }}</strong>.
                    @else
                        Jadwal pendaftaran belum dibuka oleh panitia. Silakan hubungi pihak madrasah untuk informasi lebih lanjut.
                    @endif
                </p>
                @if(!empty($settings['ppdb_info']))
                    <div class="mt-4 p-4 bg-slate-50 rounded-xl text-sm text-slate-700">{{ $settings['ppdb_info'] }}</div>
                @endif
                <a href="{{ route('home') }}" class="inline-block mt-6 bg-emerald-700 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-emerald-800">
                    Kembali ke Beranda
                </a>
            </div>
        @else
            <div class="bg-white rounded-3xl shadow-sm p-6 md:p-8 border border-slate-200">
                <div class="mb-6 pb-4 border-b">
                    <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full text-xs font-bold mb-2">
                        <i class="fa-solid fa-circle-dot mr-1"></i> Pendaftaran Dibuka
                    </span>
                    <h1 class="text-2xl font-bold text-slate-900">Formulir Pendaftaran Siswa Baru</h1>
                    @if(!empty($settings['ppdb_info']))
                        <p class="text-sm text-slate-500 mt-1">{{ $settings['ppdb_info'] }}</p>
                    @endif
                </div>

                <form action="{{ route('ppdb.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Sesuai Ijazah / KK" class="w-full border rounded-xl px-3.5 py-2.5">
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold mb-1">NISN (Opsional)</label>
                            <input type="text" name="nisn" value="{{ old('nisn') }}" placeholder="10 digit angka" class="w-full border rounded-xl px-3.5 py-2.5">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">NIK (Opsional)</label>
                            <input type="text" name="nik" value="{{ old('nik') }}" placeholder="16 digit angka di KK" class="w-full border rounded-xl px-3.5 py-2.5">
                        </div>
                    </div>

                    <div class="grid md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                            <select name="gender" required class="w-full border rounded-xl px-3.5 py-2.5">
                                <option value="L" {{ old('gender') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                <option value="P" {{ old('gender') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Tempat Lahir <span class="text-red-500">*</span></label>
                            <input type="text" name="birth_place" value="{{ old('birth_place') }}" required class="w-full border rounded-xl px-3.5 py-2.5">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Tanggal Lahir <span class="text-red-500">*</span></label>
                            <input type="date" name="birth_date" value="{{ old('birth_date') }}" required class="w-full border rounded-xl px-3.5 py-2.5">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">Asal Sekolah (MTs / SMP) <span class="text-red-500">*</span></label>
                        <input type="text" name="origin_school" value="{{ old('origin_school') }}" required placeholder="cth: MTs Mambaul Ulum / SMPN 1..." class="w-full border rounded-xl px-3.5 py-2.5">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">Alamat Lengkap <span class="text-red-500">*</span></label>
                        <textarea name="address" rows="2" required placeholder="Dusun, Desa, Kecamatan..." class="w-full border rounded-xl px-3.5 py-2.5">{{ old('address') }}</textarea>
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold mb-1">Nama Orang Tua / Wali <span class="text-red-500">*</span></label>
                            <input type="text" name="parent_name" value="{{ old('parent_name') }}" required class="w-full border rounded-xl px-3.5 py-2.5">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">No. HP / WhatsApp Aktif <span class="text-red-500">*</span></label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="cth: 081234567890" class="w-full border rounded-xl px-3.5 py-2.5">
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 border border-dashed border-slate-300 rounded-xl">
                        <label class="block text-sm font-semibold mb-1">Upload Foto / Scan Kartu Keluarga (KK) — <span class="text-emerald-700 font-normal">Opsional</span></label>
                        <input type="file" name="kk_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-sm">
                        <p class="text-xs text-slate-500 mt-1">Boleh dikosongkan dulu jika belum membawa KK, pendaftaran tetap bisa dikirim.</p>
                    </div>

                    <button type="submit" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-3 rounded-xl shadow transition">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Kirim Pendaftaran
                    </button>
                </form>
            </div>
        @endif
    </main>

</body>
</html>
