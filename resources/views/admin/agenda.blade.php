<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda & Pengumuman - Admin {{ $settings['school_name'] ?? 'MAS Mambaul Ulum' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">

    <!-- Header -->
    <header class="bg-emerald-900 text-white shadow-sm">
        <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-bold text-lg flex items-center gap-2">
                    <i class="fa-solid fa-calendar-days text-emerald-300"></i>
                    Agenda & Pengumuman (EMA & EMU)
                </h1>
                <p class="text-xs text-emerald-200">
                    Input sekali di sini → otomatis terbaca EMA & EMU + siap salin ke grup WhatsApp walas/kelas.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ url('/ema-emu') }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-xs font-semibold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-robot"></i> Cek EMA/EMU
                </a>
                <a href="{{ url('/admin') }}"
                   class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Admin
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-6 space-y-6">

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
                <p class="font-bold mb-1">Periksa kembali isian form:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Tambah / Edit Agenda -->
        <section id="agendaFormCard" class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 id="formHeading" class="font-bold text-base text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle text-emerald-600"></i> Tambah Agenda / Pengumuman Baru
                </h2>
                <button type="button" id="btnCancelEdit" onclick="resetForm()"
                        class="hidden text-xs font-semibold text-rose-600 hover:text-rose-700 px-3 py-1.5 rounded-lg bg-rose-50">
                    Batal Edit
                </button>
            </div>

            <form action="{{ route('admin.agenda.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="id" id="fieldId" value="">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Judul Agenda / Pengumuman <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" id="fieldTitle" required
                               placeholder="cth: Perpisahan Kelas XII / Rapat Persiapan Ujian / Upacara Khusus"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" name="date_start" id="fieldDateStart" required
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Tanggal Selesai <span class="text-xs text-slate-400">(opsional jika 1 hari)</span></label>
                        <input type="date" name="date_end" id="fieldDateEnd"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Sasaran <span class="text-rose-500">*</span></label>
                        <select name="target" id="fieldTarget" required
                                class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <option value="Semua">Semua</option>
                            <option value="Kelas X">Kelas X</option>
                            <option value="Kelas XI">Kelas XI</option>
                            <option value="Kelas XII">Kelas XII</option>
                            <option value="Guru & Staf">Guru & Staf</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Seragam Khusus <span class="text-xs text-slate-400">(menimpa jadwal rutin)</span></label>
                        <input type="text" name="uniform" id="fieldUniform"
                               placeholder="cth: Baju Muslim Putih / Pramuka Lengkap / Batik"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Jam <span class="text-xs text-slate-400">(opsional)</span></label>
                        <input type="text" name="time" id="fieldTime"
                               placeholder="cth: 07.30 - 11.30 WIB"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Lokasi <span class="text-xs text-slate-400">(opsional)</span></label>
                        <input type="text" name="location" id="fieldLocation"
                               placeholder="cth: Halaman Madrasah / Ruang Guru"
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Detail Singkat <span class="text-xs text-slate-400">(1–2 kalimat biar enak dibacakan suara)</span></label>
                        <textarea name="details" id="fieldDetails" rows="2"
                                  placeholder="cth: Harap membawa alat tulis dan hadir 15 menit lebih awal."
                                  class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="submit" id="btnSubmit"
                            class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-save"></i> Simpan Agenda
                    </button>
                </div>
            </form>
        </section>

        <!-- Daftar Agenda -->
        <section class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="font-bold text-base text-slate-800">
                    Daftar Agenda & Pengumuman ({{ count($agendas) }})
                </h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="filterList('all')" data-filter="all"
                            class="filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-700 text-white">Semua</button>
                    <button type="button" onclick="filterList('active')" data-filter="active"
                            class="filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">Aktif</button>
                    <button type="button" onclick="filterList('past')" data-filter="past"
                            class="filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">Sudah Lewat</button>
                </div>
            </div>

            @if(empty($agendas))
                <div class="text-center py-10 text-slate-400 text-sm">
                    <i class="fa-regular fa-calendar-xmark text-3xl mb-2 block"></i>
                    Belum ada agenda atau pengumuman. Tambahkan lewat form di atas!
                </div>
            @else
                <div id="agendaList" class="space-y-3">
                    @foreach($agendas as $item)
                        @php
                            $badgeClass = match($item['badge']) {
                                'Hari Ini'    => 'bg-amber-100 text-amber-800 border-amber-200',
                                'Besok'       => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                                'Sudah Lewat' => 'bg-slate-200 text-slate-500 border-slate-300',
                                default       => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            };
                        @endphp
                        <div class="agenda-card border rounded-xl p-4 {{ $item['is_past'] ? 'bg-slate-50 border-slate-200 opacity-75' : 'bg-white border-slate-200' }}"
                             data-past="{{ $item['is_past'] ? '1' : '0' }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1.5 flex-1 min-w-[240px]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border {{ $badgeClass }}">
                                            {{ $item['badge'] }}
                                        </span>
                                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                            {{ $item['target'] }}
                                        </span>
                                        @if($item['uniform'] !== '')
                                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                <i class="fa-solid fa-shirt mr-1"></i> {{ $item['uniform'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="font-bold text-slate-900">{{ $item['title'] }}</h3>
                                    <p class="text-xs text-slate-600 flex flex-wrap gap-x-4 gap-y-1">
                                        <span><i class="fa-regular fa-calendar mr-1 text-emerald-600"></i>{{ $item['date_label'] }}</span>
                                        @if($item['time'] !== '')
                                            <span><i class="fa-regular fa-clock mr-1 text-emerald-600"></i>{{ $item['time'] }}</span>
                                        @endif
                                        @if($item['location'] !== '')
                                            <span><i class="fa-solid fa-location-dot mr-1 text-emerald-600"></i>{{ $item['location'] }}</span>
                                        @endif
                                    </p>
                                    @if($item['details'] !== '')
                                        <p class="text-xs text-slate-700 pt-1">{{ $item['details'] }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <button type="button" onclick="copyWa('{{ $item['id'] }}', this)"
                                            class="px-3 py-1.5 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-semibold transition flex items-center gap-1">
                                        <i class="fa-brands fa-whatsapp"></i> Salin WA
                                    </button>
                                    <button type="button" onclick="editAgenda('{{ $item['id'] }}')"
                                            class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold transition">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form action="{{ route('admin.agenda.delete', $item['id']) }}" method="POST"
                                          onsubmit="return confirm('Hapus agenda ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <p class="text-xs text-slate-500 text-center">
            Tips: Jadwal <strong>seragam rutin</strong> (Senin–Sabtu) & jam masuk tetap disimpan di <strong>Profil & Pengaturan → Pengetahuan Tambahan EMA & EMU</strong>. Agenda di halaman ini khusus untuk acara bertanggal pasti & pengecualian seragam.
        </p>
    </main>

    <script>
        const agendasData = @json($agendas);
        const schoolName = @json($settings['school_name'] ?? 'MAS Mambaul Ulum');
        const emaUrl = @json(url('/ema-emu'));

        function editAgenda(id) {
            const item = agendasData.find(a => String(a.id) === String(id));
            if (!item) return;

            document.getElementById('fieldId').value = item.id || '';
            document.getElementById('fieldTitle').value = item.title || '';
            document.getElementById('fieldDateStart').value = item.date_start || '';
            document.getElementById('fieldDateEnd').value = item.date_end === item.date_start ? '' : (item.date_end || '');
            document.getElementById('fieldTarget').value = item.target || 'Semua';
            document.getElementById('fieldUniform').value = item.uniform || '';
            document.getElementById('fieldTime').value = item.time || '';
            document.getElementById('fieldLocation').value = item.location || '';
            document.getElementById('fieldDetails').value = item.details || '';

            document.getElementById('formHeading').innerHTML = '<i class="fa-solid fa-pen-to-square text-amber-600"></i> Edit Agenda';
            document.getElementById('btnSubmit').innerHTML = '<i class="fa-solid fa-save"></i> Update Agenda';
            document.getElementById('btnCancelEdit').classList.remove('hidden');

            document.getElementById('agendaFormCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function resetForm() {
            document.getElementById('fieldId').value = '';
            document.getElementById('fieldTitle').value = '';
            document.getElementById('fieldDateStart').value = '';
            document.getElementById('fieldDateEnd').value = '';
            document.getElementById('fieldTarget').value = 'Semua';
            document.getElementById('fieldUniform').value = '';
            document.getElementById('fieldTime').value = '';
            document.getElementById('fieldLocation').value = '';
            document.getElementById('fieldDetails').value = '';

            document.getElementById('formHeading').innerHTML = '<i class="fa-solid fa-plus-circle text-emerald-600"></i> Tambah Agenda / Pengumuman Baru';
            document.getElementById('btnSubmit').innerHTML = '<i class="fa-solid fa-save"></i> Simpan Agenda';
            document.getElementById('btnCancelEdit').classList.add('hidden');
        }

        function buildWaText(item) {
            const lines = [
                `📢 *INFO MADRASAH — ${schoolName}*`,
                `📌 *${item.title}*`,
                `🗓 Tanggal: ${item.date_label || item.date_start}`,
            ];
            if (item.time) lines.push(`⏰ Jam: ${item.time}`);
            if (item.location) lines.push(`📍 Lokasi: ${item.location}`);
            lines.push(`👥 Sasaran: ${item.target || 'Semua'}`);
            if (item.uniform) lines.push(`👔 Seragam: ${item.uniform}`);
            if (item.details) {
                lines.push('');
                lines.push(item.details);
            }
            lines.push('');
            lines.push(`_(Bisa ditanyakan kapan saja ke EMA & EMU: ${emaUrl})_`);
            return lines.join('\n');
        }

        function copyWa(id, btn) {
            const item = agendasData.find(a => String(a.id) === String(id));
            if (!item) return;

            const text = buildWaText(item);
            const originalHtml = btn.innerHTML;
            const markCopied = () => {
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin!';
                setTimeout(() => { btn.innerHTML = originalHtml; }, 1800);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(markCopied).catch(() => fallbackCopy(text, markCopied));
            } else {
                fallbackCopy(text, markCopied);
            }
        }

        function fallbackCopy(text, done) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
            done();
        }

        function filterList(mode) {
            document.querySelectorAll('.filter-btn').forEach(b => {
                const active = b.dataset.filter === mode;
                b.className = active
                    ? 'filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-700 text-white'
                    : 'filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200';
            });

            document.querySelectorAll('.agenda-card').forEach(card => {
                const isPast = card.dataset.past === '1';
                if (mode === 'all') card.classList.remove('hidden');
                else if (mode === 'active') card.classList.toggle('hidden', isPast);
                else if (mode === 'past') card.classList.toggle('hidden', !isPast);
            });
        }
    </script>
</body>
</html>
