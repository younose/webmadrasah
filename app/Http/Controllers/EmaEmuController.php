<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EmaEmuController extends Controller
{
    private const AGENDA_KEY = 'ema_emu_agendas';

    private const ALLOWED_TARGETS = [
        'Semua',
        'Kelas X',
        'Kelas XI',
        'Kelas XII',
        'Guru & Staf',
    ];

    // Menampilkan halaman layar penuh (Kiosk) EMA & EMU
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $allAgendas = $this->loadAgendas($settings);
        $activeAgendas = $this->filterActiveAgendas($allAgendas, $today);

        // Ambil agenda hari ini & besok (atau 3 agenda aktif terdekat) untuk strip layar kiosk
        $tomorrowStr = $today->copy()->addDay()->toDateString();
        $todayStr = $today->toDateString();

        $kioskAgendas = array_values(array_filter(
            $activeAgendas,
            fn ($a) => $a['date_start'] <= $tomorrowStr && $a['date_end'] >= $todayStr
        ));

        if (empty($kioskAgendas)) {
            $kioskAgendas = array_slice($activeAgendas, 0, 3);
        } else {
            $kioskAgendas = array_slice($kioskAgendas, 0, 4);
        }

        foreach ($kioskAgendas as &$item) {
            $item['badge'] = $this->agendaBadge($item, $today);
            $item['date_label'] = $this->formatAgendaDateRange($item['date_start'], $item['date_end']);
        }
        unset($item);

        return view('ema-emu', compact('settings', 'kioskAgendas'));
    }

    // Halaman Admin: Kelola Agenda & Pengumuman (Zero-Migration via Setting JSON)
    public function agendaIndex()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $agendas = $this->loadAgendas($settings);

        foreach ($agendas as &$item) {
            $item['badge'] = $this->agendaBadge($item, $today);
            $item['is_past'] = $item['date_end'] < $today->toDateString();
            $item['date_label'] = $this->formatAgendaDateRange($item['date_start'], $item['date_end']);
        }
        unset($item);

        return view('admin.agenda', compact('settings', 'agendas'));
    }

    // Simpan atau Update Agenda
    public function agendaStore(Request $request)
    {
        $validated = $request->validate([
            'id'         => 'nullable|string|max:40',
            'title'      => 'required|string|max:140',
            'date_start' => 'required|date_format:Y-m-d',
            'date_end'   => 'nullable|date_format:Y-m-d',
            'time'       => 'nullable|string|max:100',
            'location'   => 'nullable|string|max:150',
            'target'     => 'required|in:' . implode(',', self::ALLOWED_TARGETS),
            'uniform'    => 'nullable|string|max:150',
            'details'    => 'nullable|string|max:500',
        ]);

        $dateStart = $validated['date_start'];
        $dateEnd = !empty($validated['date_end']) && $validated['date_end'] >= $dateStart
            ? $validated['date_end']
            : $dateStart;

        $settings = Setting::pluck('value', 'key')->toArray();
        $agendas = $this->loadAgendas($settings);

        $inputId = trim((string) ($validated['id'] ?? ''));
        $record = [
            'id'         => $inputId !== '' ? preg_replace('/[^a-zA-Z0-9_-]/', '', $inputId) : Str::lower(Str::random(10)),
            'title'      => trim($validated['title']),
            'date_start' => $dateStart,
            'date_end'   => $dateEnd,
            'time'       => trim((string) ($validated['time'] ?? '')),
            'location'   => trim((string) ($validated['location'] ?? '')),
            'target'     => $validated['target'],
            'uniform'    => trim((string) ($validated['uniform'] ?? '')),
            'details'    => trim((string) ($validated['details'] ?? '')),
        ];

        $updated = false;
        if ($inputId !== '') {
            foreach ($agendas as $idx => $existing) {
                if ((string) ($existing['id'] ?? '') === $record['id']) {
                    $agendas[$idx] = $record;
                    $updated = true;
                    break;
                }
            }
        }

        if (!$updated) {
            $agendas[] = $record;
        }

        $this->saveAgendas($agendas);

        return redirect()
            ->route('admin.agenda.index')
            ->with('success', $updated ? 'Agenda berhasil diperbarui dan langsung aktif di EMA & EMU.' : 'Agenda baru berhasil disimpan dan langsung aktif di EMA & EMU.');
    }

    // Hapus Agenda
    public function agendaDelete(string $id)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $agendas = $this->loadAgendas($settings);

        $filtered = array_values(array_filter(
            $agendas,
            fn ($item) => (string) ($item['id'] ?? '') !== $id
        ));

        $this->saveAgendas($filtered);

        return redirect()
            ->route('admin.agenda.index')
            ->with('success', 'Agenda berhasil dihapus.');
    }

    // Menerima pertanyaan suara/teks dan mengembalikan jawaban + ekspresi
    public function ask(Request $request)
    {
        $request->validate([
            'question' => 'required|string|max:500',
            'persona'  => 'nullable|in:ema,emu',
            'history'  => 'nullable|array',
        ]);

        $question = trim($request->input('question'));
        $persona  = $request->input('persona', 'ema');
        $botName  = $persona === 'emu' ? 'EMU' : 'EMA';
        $today    = Carbon::now('Asia/Jakarta')->startOfDay();
        $timeInfo = $this->getCurrentTimeWib();

        // 1. Kumpulkan data asli madrasah secara real-time
        $settings = Setting::pluck('value', 'key')->toArray();
        $students = json_decode($settings['data_students'] ?? '[]', true) ?: [];
        $teachers = json_decode($settings['data_teachers'] ?? '[]', true) ?: [];
        $ekskuls  = json_decode($settings['data_extracurriculars'] ?? '[]', true) ?: [];

        $schoolName     = $settings['school_name'] ?? 'MAS Mambaul Ulum';
        $studentCount   = count($students);
        $teacherCount   = count($teachers);
        $ekskulCount    = count($ekskuls);
        $ekskulNames    = implode(', ', array_filter(array_column($ekskuls, 'name')));
        $headmaster     = $settings['headmaster_name'] ?? 'Kepala Madrasah';
        $accreditation  = $settings['accreditation_grade'] ?? 'A';
        $vision         = trim($settings['vision'] ?? '');
        $mission        = trim($settings['mission'] ?? '');
        $historyText    = trim($settings['history'] ?? '');
        $address        = trim($settings['address'] ?? '');
        $phone          = trim($settings['phone'] ?? '');
        $email          = trim($settings['email'] ?? '');
        $extraKnowledge = trim($settings['ema_emu_knowledge'] ?? '');

        $allAgendas = $this->loadAgendas($settings);
        $activeAgendas = $this->filterActiveAgendas($allAgendas, $today);
        $agendaPromptBlock = $this->buildAgendaPromptBlock(array_slice($activeAgendas, 0, 20), $today);

        $apiKey = !empty($settings['gemini_api_key'])
            ? trim($settings['gemini_api_key'])
            : env('GEMINI_API_KEY');

        $schoolData = [
            'schoolName'     => $schoolName,
            'headmaster'     => $headmaster,
            'studentCount'   => $studentCount,
            'teacherCount'   => $teacherCount,
            'ekskulCount'    => $ekskulCount,
            'ekskulNames'    => $ekskulNames,
            'accreditation'  => $accreditation,
            'vision'         => $vision,
            'mission'        => $mission,
            'history'        => $historyText,
            'address'        => $address,
            'phone'          => $phone,
            'email'          => $email,
            'extraKnowledge' => $extraKnowledge,
            'agendas'        => $activeAgendas,
        ];

        // Rapikan riwayat obrolan terakhir agar AI nyambung
        $chatHistoryInput = $request->input('history', []);
        $historyLines = [];
        if (is_array($chatHistoryInput)) {
            foreach (array_slice($chatHistoryInput, -6) as $turn) {
                if (!is_array($turn)) {
                    continue;
                }
                $role = ($turn['role'] ?? '') === 'bot' ? $botName : 'Pengunjung';
                $text = trim(mb_substr((string) ($turn['text'] ?? ''), 0, 220));
                if ($text !== '') {
                    $historyLines[] = "{$role}: {$text}";
                }
            }
        }
        $historyBlock = !empty($historyLines)
            ? "\nRiwayat obrolan sebelumnya:\n" . implode("\n", $historyLines) . "\n"
            : '';

        $apiBusy = false;
        $modelStatus = [];

        // 2. Otak AI Gemini (dengan konteks waktu WIB, agenda bertanggal, dan riwayat obrolan)
        if (!empty($apiKey)) {
            $personaStyle = $persona === 'emu'
                ? 'santai, asik, jenaka tapi tetap sopan dan keren'
                : 'ramah, ceria, hangat, sedikit usil dengan sopan';

            $systemPrompt = "Kamu adalah {$botName}, maskot robot AI resmi milik {$schoolName}. "
                . "Kepribadianmu: {$personaStyle}. "
                . "Gaya bicaramu natural seperti teman ngobrol di lobi madrasah (tidak kaku), singkat (maksimal 2-3 kalimat agar enak dibacakan suara), dan jangan memakai simbol bintang, bullet, atau markdown.\n"
                . "Waktu sekarang (WIB): {$timeInfo['full']}.\n"
                . "Besok adalah hari {$timeInfo['tomorrow']}, {$this->formatIndonesianDate($today->copy()->addDay())}.\n"
                . "ATURAN PENTING:\n"
                . "- Jika ada Agenda Khusus di tanggal yang ditanyakan dan memiliki Seragam Khusus, seragam khusus itu WAJIB mengalahkan jadwal seragam rutin harian.\n"
                . "- Perhatikan sasaran kelas (Semua / Kelas X / Kelas XI / Kelas XII / Guru & Staf) jika penanya menyebut kelasnya.\n"
                . "- Jika sapaan waktu tidak cocok dengan jam WIB sekarang (contoh: selamat pagi saat malam), balas dengan candaan ringan sambil menyebut waktu aslinya.\n"
                . "- Jika pertanyaan ngaco, iseng, atau di luar topik madrasah, tanggapi kreatif, lucu, dan sopan.\n"
                . "- Jika ditanya fakta/agenda resmi madrasah, jawab akurat dari data berikut (jangan mengarang tanggal atau angka).\n"
                . "Data resmi madrasah saat ini:\n"
                . "- Nama Madrasah: {$schoolName}\n"
                . "- Kepala Madrasah: {$headmaster}\n"
                . "- Jumlah Peserta Didik: {$studentCount} siswa\n"
                . "- Jumlah Guru & Tendik: {$teacherCount} orang\n"
                . "- Akreditasi: {$accreditation}\n"
                . "- Ekstrakurikuler ({$ekskulCount}): {$ekskulNames}\n"
                . "- Visi: " . ($vision ?: '-') . "\n"
                . "- Misi: " . ($mission ?: '-') . "\n"
                . "- Sejarah: " . ($historyText ?: '-') . "\n"
                . "- Alamat: " . ($address ?: '-') . "\n"
                . "- Kontak/WA: " . ($phone ?: '-') . "\n"
                . "- Email: " . ($email ?: '-') . "\n"
                . ($extraKnowledge !== '' ? "- Aturan & Info Tetap (Rutin): {$extraKnowledge}\n" : '')
                . "\nAgenda & Pengumuman Resmi Mendatang:\n{$agendaPromptBlock}\n"
                . $historyBlock
                . "\nATURAN WAJIB: Awali jawabanmu dengan salah satu tag emosi ini: [SENANG], [BERCANDA], [RAMAH], [MIKIR], atau [SEDIH]. "
                . "Contoh: [BERCANDA] Walah, ini sudah malam jam {$timeInfo['clock']} WIB lho, bukan pagi lagi!";

            $models = ['gemini-4-hydrogen', 'gemini-3.8-flash'];

            foreach ($models as $model) {
                try {
                    $response = Http::timeout(12)
                        ->withHeaders([
                            'Content-Type'   => 'application/json',
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                            'model' => $model,
                            'input' => $systemPrompt . "\n\nUcapan pengguna terbaru: " . $question,
                        ]);

                    if ($response->successful()) {
                        $rawText = $this->extractText($response->json() ?? []);
                        if ($rawText !== '') {
                            return response()->json($this->parseEmotion($rawText));
                        }
                        $modelStatus[$model] = 'HTTP 200 (teks kosong)';
                    } else {
                        $modelStatus[$model] = 'HTTP ' . $response->status();
                        if (in_array($response->status(), [429, 500, 503], true)) {
                            $apiBusy = true;
                        }
                    }
                } catch (\Throwable $e) {
                    $apiBusy = true;
                    $modelStatus[$model] = 'ERROR/TIMEOUT';
                }
            }
        } else {
            $modelStatus['api_key'] = 'KOSONG';
        }

        // 3. Fallback Lokal Cerdas (sadar waktu WIB, agenda bertanggal + override seragam, info tetap, dan humor)
        $local = $this->localAnswer($question, $botName, $schoolData, $timeInfo, $today);
        if ($local !== null) {
            $local['model_status'] = $modelStatus;
            return response()->json($local);
        }

        if ($apiBusy) {
            $busyReplies = [
                "Waduh, pertanyaanmu unik nih sampai otak AI {$botName} lagi ngantri sebentar di server. Coba ulangi beberapa detik lagi, atau tanya seputar agenda, seragam, visi, misi, siswa, dan guru dulu ya!",
                "Haha, server AI {$botName} lagi rame banget nih jam {$timeInfo['clock']} WIB. Sabar sebentar lalu coba tanya lagi, atau cek agenda besok dan info sekolah dulu yuk!",
                "Ups, koneksi otak panjangku lagi padat antrean sementara nih. Sambil nunggu, {$botName} tetap siap jawab jadwal acara, pengumuman, seragam, visi, misi, atau jumlah siswa kok!",
            ];

            return response()->json([
                'reply'        => $this->pick($busyReplies),
                'emotion'      => 'playful',
                'model_status' => $modelStatus,
            ]);
        }

        $fallbackReplies = [
            "Haha, pertanyaanmu bikin sirkuit {$botName} mikir keras nih! Aku paling jago soal agenda, pengumuman, seragam, visi, misi, sejarah, siswa, guru, atau ekskul.",
            "Waduh, aku {$botName} belum nangkep maksudnya nih. Coba tanya dengan kalimat lain atau soal info {$schoolName} ya!",
        ];

        return response()->json([
            'reply'        => $this->pick($fallbackReplies),
            'emotion'      => 'thinking',
            'model_status' => $modelStatus,
        ]);
    }

    private function loadAgendas(array $settings): array
    {
        $raw = json_decode($settings[self::AGENDA_KEY] ?? '[]', true);
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $start = $this->parseDateSafe((string) ($item['date_start'] ?? ''));
            if ($title === '' || $start === null) {
                continue;
            }
            $end = $this->parseDateSafe((string) ($item['date_end'] ?? ''));
            if ($end === null || $end->lt($start)) {
                $end = $start->copy();
            }

            $target = (string) ($item['target'] ?? 'Semua');
            if (!in_array($target, self::ALLOWED_TARGETS, true)) {
                $target = 'Semua';
            }

            $clean[] = [
                'id'         => preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($item['id'] ?? '')) ?: Str::lower(Str::random(10)),
                'title'      => $title,
                'date_start' => $start->toDateString(),
                'date_end'   => $end->toDateString(),
                'time'       => trim((string) ($item['time'] ?? '')),
                'location'   => trim((string) ($item['location'] ?? '')),
                'target'     => $target,
                'uniform'    => trim((string) ($item['uniform'] ?? '')),
                'details'    => trim((string) ($item['details'] ?? '')),
            ];
        }

        usort($clean, fn ($a, $b) => strcmp($a['date_start'], $b['date_start']));
        return $clean;
    }

    private function saveAgendas(array $agendas): void
    {
        usort($agendas, fn ($a, $b) => strcmp($a['date_start'], $b['date_start']));
        Setting::updateOrCreate(
            ['key' => self::AGENDA_KEY],
            ['value' => json_encode(array_values($agendas), JSON_UNESCAPED_UNICODE)]
        );
    }

    private function filterActiveAgendas(array $agendas, Carbon $today): array
    {
        $todayStr = $today->toDateString();
        return array_values(array_filter(
            $agendas,
            fn ($a) => $a['date_end'] >= $todayStr
        ));
    }

    private function parseDateSafe(string $dateStr): ?Carbon
    {
        $dateStr = trim($dateStr);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $dateStr, 'Asia/Jakarta');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function formatIndonesianDate(Carbon $date): string
    {
        $days = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $days[$date->dayOfWeek] . ', ' . $date->day . ' ' . $months[$date->month] . ' ' . $date->year;
    }

    private function formatAgendaDateRange(string $startStr, string $endStr): string
    {
        $start = $this->parseDateSafe($startStr);
        $end = $this->parseDateSafe($endStr);
        if (!$start) {
            return $startStr;
        }
        if (!$end || $startStr === $endStr) {
            return $this->formatIndonesianDate($start);
        }
        return $this->formatIndonesianDate($start) . ' s/d ' . $this->formatIndonesianDate($end);
    }

    private function agendaBadge(array $item, Carbon $today): string
    {
        $todayStr = $today->toDateString();
        $tomorrowStr = $today->copy()->addDay()->toDateString();

        if ($item['date_end'] < $todayStr) {
            return 'Sudah Lewat';
        }
        if ($item['date_start'] <= $todayStr && $item['date_end'] >= $todayStr) {
            return 'Hari Ini';
        }
        if ($item['date_start'] === $tomorrowStr) {
            return 'Besok';
        }
        return 'Akan Datang';
    }

    private function buildAgendaPromptBlock(array $activeAgendas, Carbon $today): string
    {
        if (empty($activeAgendas)) {
            return '- Belum ada agenda atau pengumuman khusus mendatang.';
        }

        $lines = [];
        foreach ($activeAgendas as $a) {
            $badge = $this->agendaBadge($a, $today);
            $dateLabel = $this->formatAgendaDateRange($a['date_start'], $a['date_end']);
            $parts = ["[{$badge}] {$dateLabel} — {$a['title']} (Sasaran: {$a['target']})"];
            if ($a['time'] !== '') {
                $parts[] = "Jam: {$a['time']}";
            }
            if ($a['location'] !== '') {
                $parts[] = "Lokasi: {$a['location']}";
            }
            if ($a['uniform'] !== '') {
                $parts[] = "Seragam Khusus: {$a['uniform']}";
            }
            if ($a['details'] !== '') {
                $parts[] = "Info: {$a['details']}";
            }
            $lines[] = '- ' . implode(' | ', $parts);
        }

        return implode("\n", $lines);
    }

    private function formatAgendaSentence(array $a): string
    {
        $dateLabel = $this->formatAgendaDateRange($a['date_start'], $a['date_end']);
        $text = "{$a['title']} pada {$dateLabel}";
        if ($a['target'] !== 'Semua') {
            $text .= " untuk {$a['target']}";
        }
        if ($a['time'] !== '') {
            $text .= ", pukul {$a['time']}";
        }
        if ($a['location'] !== '') {
            $text .= ", di {$a['location']}";
        }
        if ($a['uniform'] !== '') {
            $text .= ". Seragam khusus: {$a['uniform']}";
        }
        if ($a['details'] !== '') {
            $text .= ". {$a['details']}";
        }
        return rtrim($text, '.') . '.';
    }

    private function detectTargetAudience(string $lower): ?string
    {
        if (preg_match('/\bkelas\s*(?:12|xii)\b/u', $lower)) {
            return 'Kelas XII';
        }
        if (preg_match('/\bkelas\s*(?:11|xi)\b/u', $lower)) {
            return 'Kelas XI';
        }
        if (preg_match('/\bkelas\s*(?:10|x)\b/u', $lower)) {
            return 'Kelas X';
        }
        if (preg_match('/\b(?:guru|staf|tendik)\b/u', $lower)) {
            return 'Guru & Staf';
        }
        return null;
    }

    private function detectQueryDate(string $lower, Carbon $today): ?array
    {
        $days = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

        if (str_contains($lower, 'lusa')) {
            $d = $today->copy()->addDays(2);
            return ['date' => $d, 'label' => 'lusa', 'dayName' => $days[$d->dayOfWeek]];
        }
        if (str_contains($lower, 'besok') || str_contains($lower, 'esok')) {
            $d = $today->copy()->addDay();
            return ['date' => $d, 'label' => 'besok', 'dayName' => $days[$d->dayOfWeek]];
        }
        if (str_contains($lower, 'hari ini')) {
            return ['date' => $today->copy(), 'label' => 'hari ini', 'dayName' => $days[$today->dayOfWeek]];
        }

        $dayMap = [
            'minggu' => 0, 'ahad' => 0,
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            'sabtu' => 6,
        ];
        $normalized = str_replace(["jum'at", 'jum’at'], 'jumat', $lower);

        if (preg_match('/\b(minggu|ahad|senin|selasa|rabu|kamis|jumat|sabtu)\b/u', $normalized, $m)) {
            $targetDow = $dayMap[$m[1]];
            $diff = ($targetDow - $today->dayOfWeek + 7) % 7;
            if ($diff === 0 && str_contains($normalized, 'depan')) {
                $diff = 7;
            }
            $d = $today->copy()->addDays($diff);
            $label = $diff === 0 ? 'hari ini (' . $days[$d->dayOfWeek] . ')' : ($diff === 1 ? 'besok (' . $days[$d->dayOfWeek] . ')' : 'hari ' . $days[$d->dayOfWeek]);
            return ['date' => $d, 'label' => $label, 'dayName' => $days[$d->dayOfWeek]];
        }

        return null;
    }

    private function audienceMatches(array $agenda, ?string $audience): bool
    {
        if ($audience === null) {
            return true;
        }
        return $agenda['target'] === 'Semua' || $agenda['target'] === $audience;
    }

    private function handleAgendaOrUniformQuery(string $q, array $agendas, array $d, Carbon $today): ?array
    {
        $lower = mb_strtolower($q);
        $audience = $this->detectTargetAudience($lower);
        $dateInfo = $this->detectQueryDate($lower, $today);

        $asksUniform = $this->containsAny($lower, ['seragam', 'baju', 'pakaian', 'pakai apa', 'kostum', 'dress code']);
        $asksAgendaList = $this->containsAny($lower, ['acara', 'agenda', 'kegiatan', 'pengumuman', 'jadwal', 'ada apa', 'info terbaru']);
        $asksWeek = $this->containsAny($lower, ['minggu ini', 'pekan ini']);
        $asksWhen = $this->containsAny($lower, ['kapan', 'tanggal berapa', 'tgl berapa', 'hari apa sih']);

        // A. Pertanyaan soal Seragam (prioritas: seragam khusus agenda pada tanggal tsb -> baru seragam rutin!)
        if ($asksUniform) {
            $checkDate = $dateInfo ? $dateInfo['date'] : $today->copy();
            $checkLabel = $dateInfo ? $dateInfo['label'] : 'hari ini';
            $checkDayName = $dateInfo ? $dateInfo['dayName'] : $this->formatDayName($today);
            $dateStr = $checkDate->toDateString();

            $specialUniformAgendas = array_values(array_filter(
                $agendas,
                fn ($a) => $a['date_start'] <= $dateStr
                    && $a['date_end'] >= $dateStr
                    && $a['uniform'] !== ''
                    && $this->audienceMatches($a, $audience)
            ));

            if (!empty($specialUniformAgendas)) {
                $a = $specialUniformAgendas[0];
                $dateLabel = $this->formatIndonesianDate($checkDate);
                $targetNote = $a['target'] !== 'Semua' ? " ({$a['target']})" : '';
                return [
                    'reply'   => "Khusus {$checkLabel}, {$dateLabel}, karena ada agenda {$a['title']}{$targetNote}, seragam yang dipakai adalah {$a['uniform']}." . ($a['details'] !== '' ? " {$a['details']}" : ''),
                    'emotion' => 'happy',
                ];
            }

            // Jika user menyebut hari/besok/lusa, cari jadwal rutin seragam di Pengetahuan Tambahan
            if ($dateInfo) {
                $byDay = $this->searchExtraKnowledge("seragam {$checkDayName}", $d['extraKnowledge'] ?? '', 2);
                if ($byDay !== null) {
                    return [
                        'reply'   => "Untuk {$checkLabel} ({$checkDayName}), tidak ada seragam khusus di agenda. Jadwal rutinnya: {$byDay['reply']}",
                        'emotion' => 'happy',
                    ];
                }
            }

            $generalUniform = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 1);
            if ($generalUniform !== null) {
                return $generalUniform;
            }
        }

        // B. Pertanyaan Agenda pada tanggal tertentu (hari ini / besok / lusa / nama hari)
        if ($dateInfo && ($asksAgendaList || $this->containsAny($lower, ['libur', 'rapat', 'ujian', 'upacara', 'perpisahan']))) {
            $dateStr = $dateInfo['date']->toDateString();
            $dateLabel = $this->formatIndonesianDate($dateInfo['date']);
            $matches = array_values(array_filter(
                $agendas,
                fn ($a) => $a['date_start'] <= $dateStr
                    && $a['date_end'] >= $dateStr
                    && $this->audienceMatches($a, $audience)
            ));

            if (!empty($matches)) {
                $sentences = array_map(fn ($a) => $this->formatAgendaSentence($a), array_slice($matches, 0, 3));
                return [
                    'reply'   => "Agenda untuk {$dateInfo['label']} ({$dateLabel}): " . implode(' Selain itu, ', $sentences),
                    'emotion' => 'happy',
                ];
            }

            $audNote = $audience ? " khusus {$audience}" : '';
            return [
                'reply'   => "Untuk {$dateInfo['label']} ({$dateLabel}) belum ada agenda atau pengumuman khusus{$audNote} yang tercatat. Kegiatan berjalan seperti biasa ya!",
                'emotion' => 'neutral',
            ];
        }

        // C. Pertanyaan Agenda minggu ini atau daftar agenda terdekat
        if ($asksWeek) {
            $endWeekStr = $today->copy()->addDays(6)->toDateString();
            $matches = array_values(array_filter(
                $agendas,
                fn ($a) => $a['date_start'] <= $endWeekStr && $this->audienceMatches($a, $audience)
            ));

            if (!empty($matches)) {
                $list = array_map(fn ($a) => $this->formatAgendaSentence($a), array_slice($matches, 0, 3));
                return [
                    'reply'   => 'Agenda minggu ini di antaranya: ' . implode(' ', $list),
                    'emotion' => 'happy',
                ];
            }
            return [
                'reply'   => 'Untuk minggu ini belum ada agenda atau pengumuman khusus yang terdaftar.',
                'emotion' => 'neutral',
            ];
        }

        // D. Pencarian agenda berdasarkan kata kunci (misal: "kapan perpisahan?", "tanggal rapat", "info classmeeting")
        $genericWords = [
            'apa', 'saja', 'siapa', 'dimana', 'mana', 'kapan', 'berapa', 'bagaimana', 'kenapa',
            'mengapa', 'apakah', 'adalah', 'untuk', 'yang', 'dan', 'atau', 'di', 'ke', 'dari',
            'pada', 'dengan', 'ini', 'itu', 'ya', 'yah', 'nih', 'dong', 'ema', 'emu', 'hai',
            'halo', 'mau', 'bisa', 'ada', 'tanggal', 'tgl', 'hari', 'bulan', 'tahun', 'besok',
            'lusa', 'acara', 'agenda', 'kegiatan', 'pengumuman', 'jadwal', 'info', 'tahu',
            'madrasah', 'sekolah', 'siswa', 'kelas', 'seragam', 'baju', 'pakaian', 'pakai',
            'minggu', 'depan', 'sekarang', 'tentang', 'soal', 'nanti',
        ];
        $qClean = preg_replace('/[^a-z0-9\s]+/u', ' ', $lower);
        $qWords = array_values(array_unique(array_filter(
            preg_split('/\s+/', trim($qClean)),
            fn ($w) => mb_strlen($w) >= 4 && !in_array($w, $genericWords, true)
        )));

        if (!empty($qWords) && !empty($agendas)) {
            $bestAgenda = null;
            $bestScore = 0;

            foreach ($agendas as $a) {
                if (!$this->audienceMatches($a, $audience)) {
                    continue;
                }
                $haystack = mb_strtolower($a['title'] . ' ' . $a['details'] . ' ' . $a['location'] . ' ' . $a['uniform']);
                $score = 0;
                foreach ($qWords as $w) {
                    if (str_contains($haystack, $w)) {
                        $score += str_contains(mb_strtolower($a['title']), $w) ? 2 : 1;
                    }
                }
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestAgenda = $a;
                }
            }

            if ($bestAgenda !== null && ($bestScore >= 2 || $asksWhen || $asksAgendaList)) {
                return [
                    'reply'   => $this->formatAgendaSentence($bestAgenda),
                    'emotion' => 'happy',
                ];
            }
        }

        // E. Pertanyaan umum "ada agenda / pengumuman apa?" tanpa menyebut tanggal atau judul
        if ($asksAgendaList && !$dateInfo && !$asksWhen && empty($qWords)) {
            $filtered = array_values(array_filter($agendas, fn ($a) => $this->audienceMatches($a, $audience)));
            if (!empty($filtered)) {
                $list = array_map(fn ($a) => $this->formatAgendaSentence($a), array_slice($filtered, 0, 3));
                return [
                    'reply'   => 'Agenda terdekat di madrasah: ' . implode(' ', $list),
                    'emotion' => 'happy',
                ];
            }
            return [
                'reply'   => 'Saat ini belum ada agenda atau pengumuman khusus yang terdaftar.',
                'emotion' => 'neutral',
            ];
        }

        return null;
    }

    private function formatDayName(Carbon $date): string
    {
        $days = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
        return $days[$date->dayOfWeek];
    }

    private function getCurrentTimeWib(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $dayName = $this->formatDayName($now);
        $tomorrowName = $this->formatDayName($now->copy()->addDay());
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $hour = (int) $now->format('G');
        if ($hour >= 4 && $hour <= 10) {
            $period = 'pagi';
        } elseif ($hour >= 11 && $hour <= 14) {
            $period = 'siang';
        } elseif ($hour >= 15 && $hour <= 17) {
            $period = 'sore';
        } else {
            $period = 'malam';
        }

        $dateStr = $now->day . ' ' . $months[$now->month] . ' ' . $now->year;
        $clock = $now->format('H:i');

        return [
            'day'      => $dayName,
            'tomorrow' => $tomorrowName,
            'date'     => $dateStr,
            'clock'    => $clock,
            'period'   => $period,
            'hour'     => $hour,
            'full'     => "{$dayName}, {$dateStr} pukul {$clock} WIB ({$period})",
        ];
    }

    private function extractText(array $json): string
    {
        $rawText = '';

        if (!empty($json['outputs']) && is_array($json['outputs'])) {
            foreach ($json['outputs'] as $out) {
                if (!empty($out['text']) && is_string($out['text'])) {
                    $rawText .= $out['text'];
                } elseif (!empty($out['parts'][0]['text']) && is_string($out['parts'][0]['text'])) {
                    $rawText .= $out['parts'][0]['text'];
                } elseif (!empty($out['content']['parts'][0]['text']) && is_string($out['content']['parts'][0]['text'])) {
                    $rawText .= $out['content']['parts'][0]['text'];
                }
            }
        } elseif (!empty($json['candidates'][0]['content']['parts'][0]['text'])) {
            $rawText = $json['candidates'][0]['content']['parts'][0]['text'];
        } elseif (!empty($json['output_text']) && is_string($json['output_text'])) {
            $rawText = $json['output_text'];
        }

        return trim($rawText);
    }

    private function parseEmotion(string $text): array
    {
        $emotion = 'happy';
        if (str_contains($text, '[SEDIH]')) {
            $emotion = 'sad';
        } elseif (str_contains($text, '[MIKIR]')) {
            $emotion = 'thinking';
        } elseif (str_contains($text, '[RAMAH]')) {
            $emotion = 'neutral';
        } elseif (str_contains($text, '[BERCANDA]') || str_contains($text, '[LUCU]')) {
            $emotion = 'playful';
        }

        $cleanText = str_replace(['[SENANG]', '[BERCANDA]', '[LUCU]', '[RAMAH]', '[MIKIR]', '[SEDIH]'], '', $text);
        $cleanText = preg_replace('/[*#`]+/', '', $cleanText);
        $cleanText = trim(preg_replace('/\s+/', ' ', $cleanText));

        return ['reply' => $cleanText, 'emotion' => $emotion];
    }

    private function pick(array $items): string
    {
        return $items[array_rand($items)];
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }
        return false;
    }

    private function searchExtraKnowledge(string $q, string $extraKnowledge, int $minMatch = 1): ?array
    {
        if (trim($extraKnowledge) === '') {
            return null;
        }

        $stopWords = [
            'apa', 'saja', 'siapa', 'dimana', 'mana', 'kapan', 'berapa', 'bagaimana', 'kenapa',
            'mengapa', 'apakah', 'adalah', 'ialah', 'untuk', 'yang', 'dan', 'atau', 'di', 'ke',
            'dari', 'pada', 'dengan', 'ini', 'itu', 'ya', 'yah', 'nih', 'dong', 'kak', 'bro',
            'ema', 'emu', 'hai', 'halo', 'tolong', 'tanya', 'mau', 'bisa', 'ada', 'sampai',
            'hingga', 'hari', 'jika', 'kalau', 'akan', 'sudah', 'belum', 'tidak', 'bukan',
            'juga', 'aja', 'sih', 'nya', 'kita', 'kami', 'saya', 'aku', 'kamu', 'sekolah',
            'madrasah', 'tentang', 'soal', 'info', 'tahu',
        ];

        $qClean = preg_replace('/[^a-z0-9\s]+/u', ' ', mb_strtolower($q));
        $qWords = array_values(array_unique(array_filter(
            preg_split('/\s+/', trim($qClean)),
            fn ($w) => mb_strlen($w) >= 3 && !in_array($w, $stopWords, true)
        )));

        if (empty($qWords)) {
            return null;
        }

        $chunks = preg_split('/[\r\n]+|(?<=[.!?])\s+/', trim($extraKnowledge));
        $bestChunk = null;
        $bestScore = 0;

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            $chunkClean = preg_replace('/[^a-z0-9\s]+/u', ' ', mb_strtolower($chunk));
            $chunkWords = array_unique(array_filter(preg_split('/\s+/', trim($chunkClean))));
            $score = 0;

            foreach ($qWords as $w) {
                if (in_array($w, $chunkWords, true) || (mb_strlen($w) >= 4 && str_contains($chunkClean, $w))) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestChunk = $chunk;
            }
        }

        if ($bestChunk !== null && $bestScore >= $minMatch) {
            return [
                'reply'   => $bestChunk,
                'emotion' => 'happy',
            ];
        }

        return null;
    }

    private function localAnswer(string $q, string $botName, array $d, array $t, Carbon $today): ?array
    {
        $lower = trim(mb_strtolower($q));
        $clean = trim(preg_replace('/[^a-z0-9\s]+/u', ' ', $lower));

        // 1. Sapaan waktu (cek apakah cocok atau kebalik dengan jam WIB asli)
        $greeted = null;
        if (preg_match('/\b(?:selamat|met|slmt)\s+(pagi|siang|sore|malam)\b/u', $clean, $m)) {
            $greeted = $m[1];
        } elseif (preg_match('/^(pagi|siang|sore|malam)(?:\s+(?:ema|emu|bro|kak|semua|juga|ya|nih|dong))?$/u', $clean, $m)) {
            $greeted = $m[1];
        }

        if ($greeted !== null) {
            if ($greeted !== $t['period']) {
                return [
                    'reply' => $this->pick([
                        "Hey, bentar deh! Sekarang sudah {$t['period']} jam {$t['clock']} WIB lho, bukan {$greeted} lagi. Jangan-jangan kamu belum nengok jam ya? Selamat {$t['period']}, mau tanya apa nih?",
                        "Waduh, jam {$t['clock']} WIB kok dibilang {$greeted} sih! Kamu lagi di zona waktu luar negeri atau habis ketiduran nih? Santai, selamat {$t['period']} ya!",
                        "Eh salah alarm kayaknya! Di sini sudah hari {$t['day']} {$t['period']} pukul {$t['clock']} WIB. Selamat {$t['period']}, ada yang bisa {$botName} bantu?",
                    ]),
                    'emotion' => 'playful',
                ];
            }

            return [
                'reply' => $this->pick([
                    "Selamat {$t['period']} juga! Sekarang pukul {$t['clock']} WIB. Ada yang mau ditanyain seputar {$d['schoolName']}?",
                    "Selamat {$t['period']}! Senang banget disapa tepat waktu nih. Yuk, mau ngobrol atau tanya info madrasah?",
                ]),
                'emotion' => 'happy',
            ];
        }

        // 2. Cek Agenda, Pengumuman, & Override Seragam Khusus lebih dulu!
        $agendaHit = $this->handleAgendaOrUniformQuery($q, $d['agendas'] ?? [], $d, $today);
        if ($agendaHit !== null) {
            return $agendaHit;
        }

        // 3. Pertanyaan jam, hari, dan tanggal real-time WIB
        if ($this->containsAny($lower, ['jam berapa', 'pukul berapa'])) {
            return [
                'reply'   => "Sekarang pukul {$t['clock']} WIB waktu {$t['period']}, hari {$t['day']} tanggal {$t['date']}.",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['besok hari apa', 'hari apa besok'])) {
            return [
                'reply'   => "Kalau sekarang hari {$t['day']}, berarti besok hari {$t['tomorrow']} dong! Jangan sampai salah jadwal ya.",
                'emotion' => 'playful',
            ];
        }
        if ($this->containsAny($lower, ['hari apa', 'tanggal berapa'])) {
            return [
                'reply'   => "Sekarang hari {$t['day']}, tanggal {$t['date']} pukul {$t['clock']} WIB.",
                'emotion' => 'happy',
            ];
        }

        // 4. Pengetahuan Tambahan (cocok >= 2 kata kunci)
        $extraStrong = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 2);
        if ($extraStrong !== null) {
            return $extraStrong;
        }

        // 5. Data resmi madrasah
        if (str_contains($lower, 'visi') && $d['vision'] !== '') {
            return [
                'reply'   => "Visi {$d['schoolName']} adalah: " . preg_replace('/\s+/', ' ', $d['vision']),
                'emotion' => 'happy',
            ];
        }
        if (str_contains($lower, 'misi') && $d['mission'] !== '') {
            $cleanMission = preg_replace('/(?:^|\s)-\s*/', ' ', $d['mission']);
            $cleanMission = trim(preg_replace('/\s+/', ' ', $cleanMission));
            return [
                'reply'   => "Misi {$d['schoolName']} di antaranya: {$cleanMission}",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['sejarah', 'berdiri', 'didirikan']) && $d['history'] !== '') {
            return [
                'reply'   => preg_replace('/\s+/', ' ', $d['history']),
                'emotion' => 'neutral',
            ];
        }
        if ($this->containsAny($lower, ['alamat', 'lokasi', 'di mana', 'dimana']) && $d['address'] !== '') {
            return [
                'reply'   => "{$d['schoolName']} beralamat di {$d['address']}.",
                'emotion' => 'happy',
            ];
        }
        if (
            $this->containsAny($lower, ['kontak', 'telepon', 'telp', 'whatsapp', 'email']) ||
            preg_match('/\bwa\b/', $lower)
        ) {
            $parts = [];
            if ($d['phone'] !== '') {
                $parts[] = "nomor {$d['phone']}";
            }
            if ($d['email'] !== '') {
                $parts[] = "email {$d['email']}";
            }
            if (!empty($parts)) {
                return [
                    'reply'   => "Kamu bisa menghubungi {$d['schoolName']} melalui " . implode(' atau ', $parts) . '.',
                    'emotion' => 'happy',
                ];
            }
        }
        if ($this->containsAny($lower, ['siswa', 'murid'])) {
            return [
                'reply'   => "Saat ini jumlah peserta didik di {$d['schoolName']} tercatat sebanyak {$d['studentCount']} siswa.",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['guru', 'tendik'])) {
            return [
                'reply'   => "Di {$d['schoolName']} terdapat {$d['teacherCount']} guru dan tenaga kependidikan yang siap membimbing siswa.",
                'emotion' => 'happy',
            ];
        }
        if (str_contains($lower, 'kepala')) {
            return [
                'reply'   => "Kepala Madrasah {$d['schoolName']} adalah {$d['headmaster']}.",
                'emotion' => 'neutral',
            ];
        }
        if ($this->containsAny($lower, ['ekskul', 'ekstrakurikuler'])) {
            $list = $d['ekskulNames'] ? " di antaranya {$d['ekskulNames']}" : '';
            return [
                'reply'   => "Kami memiliki {$d['ekskulCount']} kegiatan ekstrakurikuler{$list}.",
                'emotion' => 'happy',
            ];
        }
        if (str_contains($lower, 'akreditasi')) {
            return [
                'reply'   => "Alhamdulillah, {$d['schoolName']} telah terakreditasi {$d['accreditation']}.",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['ppdb', 'daftar'])) {
            return [
                'reply'   => "Untuk pendaftaran siswa baru, silakan klik menu PPDB Online di halaman utama website kami ya!",
                'emotion' => 'happy',
            ];
        }

        // 6. Pengetahuan tambahan cocok 1 kata kunci
        $extraSingle = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 1);
        if ($extraSingle !== null) {
            return $extraSingle;
        }

        // 7. Candaan, obrolan santai, & respon pertanyaan ngaco
        if ($this->containsAny($lower, ['budeg', 'tuli', 'gak denger', 'ga denger', 'kurang denger', 'susah banget'])) {
            return [
                'reply' => $this->pick([
                    "Aduh ampun bos, tadi telinga mikrofonku lagi nyetel frekuensi nih! Sekarang sudah jelas kok, coba ngomong santai aja.",
                    "Eits, {$botName} nggak budeg dong, cuma kadang sinyalnya malu-malu! Yuk lanjut, mau tanya apa lagi?",
                ]),
                'emotion' => 'playful',
            ];
        }
        if ($this->containsAny($lower, ['apa kabar', 'lagi ngapain', 'gimana kabarnya', 'kabarnya'])) {
            return [
                'reply' => $this->pick([
                    "Alhamdulillah sehat walafiat, bateraiku juga aman! Kamu gimana kabarnya {$t['period']} ini?",
                    "Lagi standby aja nih nunggu yang ngajak ngobrol biar nggak sepi di layar. Kamu sendiri lagi sibuk apa?",
                ]),
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['pacar', 'jodoh', 'nikah', 'gombal', 'cinta', 'sayang'])) {
            return [
                'reply' => $this->pick([
                    "Waduh, aku cuma robot madrasah lho, masa jodohku colokan listrik! Mending fokus belajar dulu biar masa depan makin cerah.",
                    "Haha, kalau ditanya soal jodoh aku ikut bingung, soalnya perasaanku berbasis kode PHP. Tapi kalau soal {$d['schoolName']} aku selalu siap!",
                ]),
                'emotion' => 'playful',
            ];
        }
        if ($this->containsAny($lower, ['cantik', 'ganteng', 'keren', 'pintar', 'hebat', 'lucu banget', 'imut'])) {
            return [
                'reply' => $this->pick([
                    "Ih bisa aja nih, jadi ikut bersinar layar robotku! Makasih ya, kamu juga nggak kalah keren.",
                    "Wah terima kasih pujiannya, nanti {$botName} makin semangat nih bantu warga {$d['schoolName']}!",
                ]),
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['lapar', 'makan', 'minum', 'haus'])) {
            return [
                'reply' => $this->pick([
                    "Kalau kamu lapar buruan makan dulu gih, nanti malah nggak fokus! Kalau aku sih cukup dikasih listrik sama Wi-Fi aja udah kenyang.",
                    "Waduh jam {$t['clock']} WIB enaknya ngemil yang hangat nih. Jangan lupa minum air putih juga ya!",
                ]),
                'emotion' => 'playful',
            ];
        }
        if ($this->containsAny($lower, ['ngantuk', 'tidur', 'capek', 'lelah'])) {
            return [
                'reply' => $t['period'] === 'malam'
                    ? "Memang sudah jam {$t['clock']} WIB nih, waktunya istirahat biar besok segar berangkat ke madrasah!"
                    : "Wah lagi capek ya? Coba tarik napas panjang dan minum air dulu biar semangat balik lagi!",
                'emotion' => 'neutral',
            ];
        }
        if ($this->containsAny($lower, ['bosan', 'gabut', 'bosen'])) {
            return [
                'reply' => $this->pick([
                    "Kalau gabut, sini ngobrol sama {$botName} aja! Mau minta pantun atau kuis kecil-kecilan?",
                    "Bosen? Coba ajak aku bercanda atau tanya fakta unik {$d['schoolName']}, siapa tahu jadi nggak gabut lagi!",
                ]),
                'emotion' => 'playful',
            ];
        }
        if (str_contains($lower, 'pantun')) {
            return [
                'reply' => $this->pick([
                    "Jalan-jalan ke Margoyoso, jangan lupa beli ketupat. Mari belajar di {$d['schoolName']}, ilmunya berkah dan bermanfaat!",
                    "Minum kopi di waktu senja, ditemani roti yang hangat. Walau {$botName} cuma robot saja, doaku selalu biar kamu semangat!",
                ]),
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['canda', 'joke', 'lawak', 'tebak', 'humor'])) {
            return [
                'reply' => $this->pick([
                    "Kenapa robot nggak pernah masuk angin? Soalnya bodinya pakai casing, bukan baju tipis! Hehe.",
                    "Tebak-tebakan nih: sekolah apa yang paling sering ditanyain jam? Madrasah, soalnya muridnya nanya terus kapan bel pulang!",
                ]),
                'emotion' => 'playful',
            ];
        }
        if (str_contains($lower, 'nyanyi')) {
            return [
                'reply'   => "Kalau {$botName} nyanyi takutnya speaker ruangan langsung pada kabur, mending aku kasih pantun atau info keren aja ya!",
                'emotion' => 'playful',
            ];
        }
        if ($this->containsAny($lower, ['tugas', 'ujian', 'ulangan', 'males', 'malas']) || preg_match('/\bpr\b/', $lower)) {
            return [
                'reply'   => "Wajar kok kadang malas, tapi dikerjakan pelan-pelan satu nomor dulu aja biar cepet beres. Semangat ya!",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['bodoh', 'gila', 'aneh', 'ngaco', 'jelek', 'nyebelin'])) {
            return [
                'reply' => $this->pick([
                    "Waduh jangan galak-galak dong sama maskot sendiri, nanti layarku ikutan merajuk nih! Hehe, yuk tanya yang baik aja.",
                    "Santai bro, robotnya juga masih belajar biar makin pinter nih. Kasih kesempatan kedua dong!",
                ]),
                'emotion' => 'sad',
            ];
        }
        if (preg_match('/\b(?:tes|test|cek)\b/', $lower)) {
            return [
                'reply'   => "Tes satu dua tiga, suara masuk jelas! Aku {$botName} sudah siap diajak ngobrol nih.",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['dadah', 'bye', 'sampai jumpa', 'cukup', 'sudah dulu', 'selesai', 'stop', 'diam'])) {
            return [
                'reply'    => "Siap, makasih sudah ngobrol sama {$botName}! Kapan-kapan panggil lagi ya.",
                'emotion'  => 'happy',
                'end_chat' => true,
            ];
        }
        if ($this->containsAny($lower, ['terima kasih', 'makasih', 'thanks', 'nuhun'])) {
            return [
                'reply'    => "Sama-sama! Senang bisa bantu. Kalau masih ada yang mau ditanyakan, langsung ngomong aja ya!",
                'emotion'  => 'happy',
                'end_chat' => false,
            ];
        }
        if ($this->containsAny($lower, ['assalam'])) {
            return [
                'reply'   => "Waalaikumsalam warahmatullahi wabarakatuh! Aku {$botName}, ada yang bisa dibantu {$t['period']} ini?",
                'emotion' => 'happy',
            ];
        }
        if ($this->containsAny($lower, ['halo', 'hai', 'hey', 'siapa kamu', 'siapa nama'])) {
            return [
                'reply'   => "Halo! Aku {$botName}, maskot AI {$d['schoolName']}. Langsung ngobrol aja, mau tanya agenda besok, seragam, info madrasah, atau bercanda juga boleh!",
                'emotion' => 'happy',
            ];
        }

        return null;
    }
}
