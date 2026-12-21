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

    // Menerima pertanyaan suara/teks dan mengembalikan jawaban + ekspresi + konteks entitas
    public function ask(Request $request)
    {
        $request->validate([
            'question'       => 'required|string|max:500',
            'persona'        => 'nullable|in:ema,emu',
            'history'        => 'nullable|array',
            'entity_context' => 'nullable|array',
        ]);

        $question = trim($request->input('question'));
        $persona  = $request->input('persona', 'ema');
        $botName  = $persona === 'emu' ? 'EMU' : 'EMA';
        $today    = Carbon::now('Asia/Jakarta')->startOfDay();
        $timeInfo = $this->getCurrentTimeWib();

        // 1. Kumpulkan data asli madrasah secara real-time
        $settings    = Setting::pluck('value', 'key')->toArray();
        $rawStudents = json_decode($settings['data_students'] ?? '[]', true) ?: [];
        $rawTeachers = json_decode($settings['data_teachers'] ?? '[]', true) ?: [];
        $ekskuls     = json_decode($settings['data_extracurriculars'] ?? '[]', true) ?: [];

        $students = $this->normalizeStudents($rawStudents);
        $teachers = $this->normalizeTeachers($rawTeachers);

        $schoolName     = $settings['school_name'] ?? 'MAS Mambaul Ulum';
        $studentCount   = !empty($students) ? count($students) : count($rawStudents);
        $teacherCount   = !empty($teachers) ? count($teachers) : count($rawTeachers);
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

        $allAgendas        = $this->loadAgendas($settings);
        $activeAgendas     = $this->filterActiveAgendas($allAgendas, $today);
        $agendaPromptBlock = $this->buildAgendaPromptBlock(array_slice($activeAgendas, 0, 20), $today);

        $prevEntityContext = $this->sanitizeEntityContext($request->input('entity_context'));
        $directoryResult   = $this->resolveDirectoryQuery($question, $students, $teachers, $prevEntityContext, $schoolName, $botName);
        $nextEntityContext = $directoryResult['next_context'] ?? null;
        $directorySnippet  = $directoryResult['prompt_snippet'] ?? '';

        $apiKey = !empty($settings['gemini_api_key'])
            ? trim($settings['gemini_api_key'])
            : env('GEMINI_API_KEY');

        $schoolData = [
            'schoolName'      => $schoolName,
            'headmaster'      => $headmaster,
            'studentCount'    => $studentCount,
            'teacherCount'    => $teacherCount,
            'ekskulCount'     => $ekskulCount,
            'ekskulNames'     => $ekskulNames,
            'accreditation'   => $accreditation,
            'vision'          => $vision,
            'mission'         => $mission,
            'history'         => $historyText,
            'address'         => $address,
            'phone'           => $phone,
            'email'           => $email,
            'extraKnowledge'  => $extraKnowledge,
            'agendas'         => $activeAgendas,
            'directoryResult' => $directoryResult,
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

        // 2. Otak AI Gemini (menyertakan konteks waktu WIB, agenda, dan hasil pencarian siswa/guru yang relevan saja)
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
                . "- Jika penanya menanyakan nama siswa/guru atau lanjutannya (kelas berapa, ngajar apa, jabatannya apa), WAJIB jawab akurat hanya berdasarkan Data Pencarian Siswa/Guru di bawah (jangan mengarang nama, kelas, atau mapel).\n"
                . "- Jika sapaan waktu tidak cocok dengan jam WIB sekarang (contoh: selamat pagi saat malam), balas dengan candaan ringan sambil menyebut waktu aslinya.\n"
                . "- Jika pertanyaan ngaco, iseng, atau di luar topik madrasah, tanggapi kreatif, lucu, dan sopan.\n"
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
                . ($directorySnippet !== '' ? "\nData Pencarian Siswa/Guru yang Relevan:\n{$directorySnippet}\n" : '')
                . $historyBlock
                . "\nATURAN WAJIB: Awali jawabanmu dengan salah satu tag emosi ini: [SENANG], [BERCANDA], [RAMAH], [MIKIR], atau [SEDIH]. "
                . "Contoh: [BERCANDA] Walah, ini sudah malam jam {$timeInfo['clock']} WIB lho, bukan pagi lagi!";

            $models = ['gemini-4-hydrogen', 'gemini-3.8-flash'];

            foreach ($models as $model) {
                try {
                    $response = Http::timeout(10)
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
                            $parsed = $this->parseEmotion($rawText);
                            $parsed['entity_context'] = $nextEntityContext;
                            return response()->json($parsed);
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

        // 3. Fallback Lokal Cerdas (sadar waktu WIB, agenda, cari siswa/guru + follow-up, info tetap, dan humor)
        $local = $this->localAnswer($question, $botName, $schoolData, $timeInfo, $today);
        if ($local !== null) {
            if (!array_key_exists('entity_context', $local)) {
                $local['entity_context'] = $nextEntityContext;
            }
            $local['model_status'] = $modelStatus;
            return response()->json($local);
        }

        if ($apiBusy) {
            $busyReplies = [
                "Waduh, kuota AI {$botName} lagi ngantri sebentar di server nih. Coba ulangi beberapa saat lagi, atau tanya dulu seputar agenda, seragam, nama siswa, guru, visi, dan misi ya!",
                "Haha, server AI {$botName} lagi padat antrean jam {$timeInfo['clock']} WIB. Sambil nunggu, aku tetap bisa jawab info siswa, guru, jadwal acara, seragam, visi, atau misi kok!",
            ];

            return response()->json([
                'reply'          => $this->pick($busyReplies),
                'emotion'        => 'playful',
                'entity_context' => $prevEntityContext,
                'model_status'   => $modelStatus,
            ]);
        }

        $fallbackReplies = [
            "Haha, pertanyaanmu bikin sirkuit {$botName} mikir keras nih! Aku paling jago soal agenda, seragam, cek nama siswa dan guru, visi, misi, sejarah, atau ekskul.",
            "Waduh, aku {$botName} belum nangkep maksudnya nih. Coba tanya dengan kalimat lain atau soal info {$schoolName} ya!",
        ];

        return response()->json([
            'reply'          => $this->pick($fallbackReplies),
            'emotion'        => 'thinking',
            'entity_context' => $prevEntityContext,
            'model_status'   => $modelStatus,
        ]);
    }

    // =========================================================================
    // PENCARIAN SISWA & GURU + KONTEKS OBROLAN LANJUTAN (FOLLOW-UP)
    // =========================================================================

    private function extractField(array $row, array $candidateKeys): string
    {
        $lowerMap = [];
        foreach ($row as $k => $v) {
            $lowerMap[mb_strtolower((string) $k)] = $v;
        }
        foreach ($candidateKeys as $key) {
            $lk = mb_strtolower($key);
            if (isset($lowerMap[$lk]) && is_scalar($lowerMap[$lk])) {
                $val = trim((string) $lowerMap[$lk]);
                if ($val !== '' && $val !== '-') {
                    return $val;
                }
            }
        }
        return '';
    }

    private function normalizeStudents(array $rawStudents): array
    {
        $list = [];
        foreach ($rawStudents as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = $this->extractField($item, ['name', 'nama', 'nama_siswa', 'nama_lengkap', 'student_name', 'full_name']);
            if ($name !== '') {
                $list[] = [
                    'name'   => $name,
                    'class'  => $this->extractField($item, ['class', 'kelas', 'rombel', 'grade', 'tingkat', 'class_name']),
                    'major'  => $this->extractField($item, ['major', 'jurusan', 'program', 'peminatan']),
                    'gender' => $this->extractField($item, ['gender', 'jk', 'jenis_kelamin', 'l_p']),
                ];
            } elseif (isset($item[0]) && is_array($item[0])) {
                // Antisipasi jika data_students dikelompokkan per kelas
                $groupClass = is_string($key) ? trim($key) : '';
                foreach ($item as $sub) {
                    if (!is_array($sub)) {
                        continue;
                    }
                    $subName = $this->extractField($sub, ['name', 'nama', 'nama_siswa', 'nama_lengkap', 'student_name']);
                    if ($subName !== '') {
                        $list[] = [
                            'name'   => $subName,
                            'class'  => $this->extractField($sub, ['class', 'kelas', 'rombel', 'grade']) ?: $groupClass,
                            'major'  => $this->extractField($sub, ['major', 'jurusan', 'program']),
                            'gender' => $this->extractField($sub, ['gender', 'jk', 'jenis_kelamin', 'l_p']),
                        ];
                    }
                }
            }
        }
        return $list;
    }

    private function normalizeTeachers(array $rawTeachers): array
    {
        $list = [];
        foreach ($rawTeachers as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = $this->extractField($item, ['name', 'nama', 'nama_guru', 'nama_lengkap', 'teacher_name', 'full_name']);
            if ($name === '') {
                continue;
            }
            $list[] = [
                'name'      => $name,
                'subject'   => $this->extractField($item, ['subject', 'mapel', 'mata_pelajaran', 'pelajaran', 'bidang', 'mengajar', 'bidang_studi']),
                'position'  => $this->extractField($item, ['position', 'jabatan', 'role', 'tugas', 'tugas_tambahan', 'status', 'keterangan', 'title']),
                'homeroom'  => $this->extractField($item, ['wali_kelas', 'homeroom', 'walas']),
                'education' => $this->extractField($item, ['education', 'pendidikan', 'lulusan', 'gelar']),
            ];
        }
        return $list;
    }

    private function sanitizeEntityContext($raw): ?array
    {
        if (!is_array($raw)) {
            return null;
        }
        $type = $raw['type'] ?? '';
        if (!in_array($type, ['student', 'teacher'], true) || empty($raw['items']) || !is_array($raw['items'])) {
            return null;
        }

        $items = [];
        foreach (array_slice($raw['items'], 0, 5) as $it) {
            if (!is_array($it) || empty($it['name'])) {
                continue;
            }
            if ($type === 'student') {
                $items[] = [
                    'name'   => mb_substr(trim((string) $it['name']), 0, 120),
                    'class'  => mb_substr(trim((string) ($it['class'] ?? '')), 0, 60),
                    'major'  => mb_substr(trim((string) ($it['major'] ?? '')), 0, 60),
                    'gender' => mb_substr(trim((string) ($it['gender'] ?? '')), 0, 30),
                ];
            } else {
                $items[] = [
                    'name'      => mb_substr(trim((string) $it['name']), 0, 120),
                    'subject'   => mb_substr(trim((string) ($it['subject'] ?? '')), 0, 120),
                    'position'  => mb_substr(trim((string) ($it['position'] ?? '')), 0, 120),
                    'homeroom'  => mb_substr(trim((string) ($it['homeroom'] ?? '')), 0, 60),
                    'education' => mb_substr(trim((string) ($it['education'] ?? '')), 0, 80),
                ];
            }
        }

        return !empty($items) ? ['type' => $type, 'items' => $items] : null;
    }

    private function extractPersonSearchTerm(string $q): string
    {
        $lower = mb_strtolower($q);
        $clean = trim(preg_replace('/[^a-z0-9\s\.\'-]+/u', ' ', $lower));

        // 1. Pola eksplisit: "namanya X" / "bernama X" / "nama X"
        if (preg_match('/\b(?:namanya|bernama|yang\s+bernama|yang\s+namanya|nama)\s+([a-z0-9\s\.\'-]{1,60})/u', $clean, $m)) {
            $candidate = $this->stripTrailingPersonFillers($m[1]);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        // 2. Pola sebutan: "guru X" / "pak X" / "bu X" / "ustadz X" / "siswa X"
        if (preg_match('/\b(?:guru|pak|bapak|bu|ibu|ustadzah|ustadz|ustad|siswa|siswanya|murid|muridnya)\s+(?:yang\s+)?(?:namanya\s+|bernama\s+)?([a-z0-9\s\.\'-]{1,60})/u', $clean, $m)) {
            $candidate = $this->stripTrailingPersonFillers($m[1]);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        // 3. Pola langsung: "X kelas berapa" / "X ngajar apa" / "X jabatannya apa"
        if (preg_match('/^([a-z0-9\s\.\'-]{2,45}?)\s+(?:kelas\s+berapa|di\s+kelas|ngajar|mengajar|mapel|jabatan|wali\s+kelas|itu\s+kelas|itu\s+ngajar|itu\s+guru|itu\s+siswa)/u', $clean, $m)) {
            $candidate = $this->stripLeadingPersonFillers($m[1]);
            $candidate = $this->stripTrailingPersonFillers($candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    private function stripLeadingPersonFillers(string $text): string
    {
        $text = trim($text);
        $pattern = '/^(?:eh|hai|halo|coba|tolong|tanya|cek|cari|apakah|apa|ada|nggak|gak|ga|tidak|yang|si|pak|bapak|bu|ibu|ustadz|ustadzah|ustad|guru|siswa|siswanya|murid|anak|kalau|kalo|terus|nah|itu|ini)\s+/u';
        while (preg_match($pattern, $text)) {
            $text = trim(preg_replace($pattern, '', $text));
        }
        return $text;
    }

    private function stripTrailingPersonFillers(string $text): string
    {
        $text = $this->stripLeadingPersonFillers($text);
        $cutPattern = '/\b(?:di\s+sekolah|disekolah|di\s+madrasah|dimadrasah|di\s+sini|disini|kelas\s+berapa|di\s+kelas|jurusan|ngajar|mengajar|mapel|mata\s+pelajaran|jabatan|jabatannya|wali\s+kelas|tugas|tugasnya|pendidikan|gak|ga|nggak|tidak|kah|apa|siapa|mana|berapa|ya|yah|nih|dong|sih|itu|ini|ada)\b.*$/u';
        $text = trim(preg_replace($cutPattern, '', $text));
        $text = trim($text, " .'-");

        // Tolak jika hasilnya cuma kata ganti / kata umum
        $blocked = ['dia', 'beliau', 'mereka', 'nya', 'ini', 'itu', 'berapa', 'apa', 'siapa', 'mana', 'sini', 'sekolah', 'madrasah', 'semua', 'semuanya', 'orang', 'anak', 'kelas'];
        if (in_array($text, $blocked, true)) {
            return '';
        }

        return $text;
    }

    private function searchPeopleByName(array $people, string $term): array
    {
        $termClean = trim(preg_replace('/[^a-z0-9\s]+/u', ' ', mb_strtolower($term)));
        if ($termClean === '') {
            return [];
        }

        $tokens = array_values(array_filter(preg_split('/\s+/', $termClean)));
        if (empty($tokens)) {
            return [];
        }

        $scored = [];
        foreach ($people as $person) {
            $nameNorm = trim(preg_replace('/[^a-z0-9\s]+/u', ' ', mb_strtolower($person['name'])));
            $nameWords = preg_split('/\s+/', $nameNorm);

            // Jika pencarian cuma 1 huruf (misal "guru a"), harus cocok tepat sebagai kata utuh
            if (count($tokens) === 1 && mb_strlen($tokens[0]) <= 2) {
                if (in_array($tokens[0], $nameWords, true)) {
                    $scored[] = ['score' => 5, 'item' => $person];
                }
                continue;
            }

            $matchedTokens = 0;
            $bonus = 0;
            foreach ($tokens as $tok) {
                if (in_array($tok, $nameWords, true)) {
                    $matchedTokens++;
                    $bonus += 3;
                } elseif (mb_strlen($tok) >= 3 && str_contains($nameNorm, $tok)) {
                    $matchedTokens++;
                    $bonus += 1;
                }
            }

            if ($matchedTokens === count($tokens)) {
                $scored[] = ['score' => $bonus, 'item' => $person];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_map(fn ($s) => $s['item'], $scored);
    }

    private function formatStudentDetail(array $s): string
    {
        $parts = [$s['name']];
        if ($s['class'] !== '') {
            $parts[] = "kelas {$s['class']}";
        }
        if ($s['major'] !== '' && !str_contains(mb_strtolower($s['class']), mb_strtolower($s['major']))) {
            $parts[] = "jurusan {$s['major']}";
        }
        if (count($parts) === 1) {
            return "{$s['name']} (detail kelasnya belum tercatat di panel admin)";
        }
        return $parts[0] . ' di ' . implode(', ', array_slice($parts, 1));
    }

    private function formatTeacherDetail(array $t, string $focus = 'all'): string
    {
        $details = [];
        if (($focus === 'all' || $focus === 'subject') && $t['subject'] !== '') {
            $details[] = "mengajar {$t['subject']}";
        }
        if (($focus === 'all' || $focus === 'position') && $t['position'] !== '') {
            $details[] = "jabatan/tugas: {$t['position']}";
        }
        if (($focus === 'all' || $focus === 'homeroom') && $t['homeroom'] !== '') {
            $details[] = "wali kelas {$t['homeroom']}";
        }
        if (($focus === 'all' || $focus === 'education') && $t['education'] !== '') {
            $details[] = "pendidikan {$t['education']}";
        }

        // Jika user tanya fokus spesifik (misal mapel) tapi kolom mapel kosong, tetap tampilkan info lain yang ada
        if (empty($details) && $focus !== 'all') {
            if ($t['subject'] !== '') {
                $details[] = "mengajar {$t['subject']}";
            }
            if ($t['position'] !== '') {
                $details[] = "jabatan/tugas: {$t['position']}";
            }
            if ($t['homeroom'] !== '') {
                $details[] = "wali kelas {$t['homeroom']}";
            }
        }

        if (empty($details)) {
            return "{$t['name']} terdaftar di data madrasah, namun detail mata pelajaran atau jabatannya belum diisi di panel admin.";
        }

        return "{$t['name']} (" . implode(', ', $details) . ').';
    }

    private function buildDirectoryPromptSnippet(string $type, array $items): string
    {
        $lines = [];
        foreach (array_slice($items, 0, 5) as $it) {
            if ($type === 'student') {
                $lines[] = '- Siswa: ' . $it['name']
                    . ($it['class'] !== '' ? ' | Kelas: ' . $it['class'] : '')
                    . ($it['major'] !== '' ? ' | Jurusan: ' . $it['major'] : '');
            } else {
                $lines[] = '- Guru/Tendik: ' . $it['name']
                    . ($it['subject'] !== '' ? ' | Mapel: ' . $it['subject'] : '')
                    . ($it['position'] !== '' ? ' | Jabatan/Tugas: ' . $it['position'] : '')
                    . ($it['homeroom'] !== '' ? ' | Wali Kelas: ' . $it['homeroom'] : '')
                    . ($it['education'] !== '' ? ' | Pendidikan: ' . $it['education'] : '');
            }
        }
        return implode("\n", $lines);
    }

    private function resolveDirectoryQuery(
        string $q,
        array $students,
        array $teachers,
        ?array $prevContext,
        string $schoolName,
        string $botName
    ): array {
        $lower = trim(mb_strtolower($q));

        // Jangan tangkap pertanyaan jumlah total ("berapa siswa", "jumlah guru")
        if ($this->containsAny($lower, ['berapa siswa', 'jumlah siswa', 'total siswa', 'berapa murid', 'jumlah murid', 'berapa guru', 'jumlah guru', 'total guru', 'berapa tendik'])) {
            return ['handled' => false, 'next_context' => null, 'prompt_snippet' => ''];
        }

        // Jangan tangkap pertanyaan agenda / seragam / visi / misi / sejarah / alamat
        if ($this->containsAny($lower, ['seragam', 'baju', 'visi', 'misi', 'sejarah', 'alamat', 'akreditasi', 'ekskul', 'ekstrakurikuler', 'ppdb', 'agenda', 'pengumuman'])) {
            return ['handled' => false, 'next_context' => null, 'prompt_snippet' => ''];
        }

        $mentionsStudent = $this->containsAny($lower, ['siswa', 'siswanya', 'murid', 'muridnya', 'anak']);
        $mentionsTeacher = $this->containsAny($lower, ['guru', 'gurunya', 'ustadz', 'ustadzah', 'ustad', 'tendik', 'staf', 'pak ', 'bapak ', 'bu ', 'ibu ']);

        $asksClass    = $this->containsAny($lower, ['kelas berapa', 'di kelas', 'kelas apa', 'kelas mana', 'rombel', 'jurusan', 'tingkat']);
        $asksSubject  = $this->containsAny($lower, ['ngajar apa', 'mengajar apa', 'mapel', 'mata pelajaran', 'pelajaran apa', 'ngajar di', 'bidang studi']);
        $asksPosition = $this->containsAny($lower, ['jabatan', 'tugasnya', 'posisi', 'sebagai apa', 'perannya']);
        $asksHomeroom = $this->containsAny($lower, ['wali kelas', 'walas']);
        $asksEdu      = $this->containsAny($lower, ['pendidikan', 'lulusan', 'gelar']);
        $asksGender   = $this->containsAny($lower, ['cowok', 'cewek', 'laki', 'perempuan', 'jenis kelamin']);
        $asksDetail   = $asksClass || $asksSubject || $asksPosition || $asksHomeroom || $asksEdu || $asksGender || $this->containsAny($lower, ['semuanya', 'semua', 'detail', 'profilnya', 'infonya', 'tentang dia', 'tentang beliau']);

        // A. Cek pertanyaan lanjutan (Follow-up) dari orang yang barusan dibahas
        if ($prevContext !== null) {
            $prevType = $prevContext['type'];
            $prevItems = $prevContext['items'];

            // Cek apakah penanya mempersempit pilihan dari daftar sebelumnya (cth: "yang Ahmad", "yang pertama", "yang kedua")
            $narrowed = $prevItems;
            if (count($prevItems) > 1) {
                if (preg_match('/\b(?:pertama|kesatu|nomor\s*1|no\s*1)\b/u', $lower)) {
                    $narrowed = [$prevItems[0]];
                } elseif (preg_match('/\b(?:kedua|nomor\s*2|no\s*2)\b/u', $lower) && isset($prevItems[1])) {
                    $narrowed = [$prevItems[1]];
                } elseif (preg_match('/\b(?:ketiga|nomor\s*3|no\s*3)\b/u', $lower) && isset($prevItems[2])) {
                    $narrowed = [$prevItems[2]];
                } else {
                    $bySubName = [];
                    foreach ($prevItems as $it) {
                        $words = array_filter(preg_split('/\s+/', mb_strtolower($it['name'])), fn ($w) => mb_strlen($w) >= 3);
                        foreach ($words as $w) {
                            if (preg_match('/\b' . preg_quote($w, '/') . '\b/u', $lower)) {
                                $bySubName[] = $it;
                                break;
                            }
                        }
                    }
                    if (!empty($bySubName) && count($bySubName) < count($prevItems)) {
                        $narrowed = $bySubName;
                    }
                }
            }

            $isStudentFollowUp = $prevType === 'student' && ($asksClass || $asksGender || $this->containsAny($lower, ['semuanya', 'sebutkan', 'detail', 'kelas', 'yang mana', 'dia']) || count($narrowed) < count($prevItems));
            $isTeacherFollowUp = $prevType === 'teacher' && ($asksSubject || $asksPosition || $asksHomeroom || $asksEdu || $this->containsAny($lower, ['ngajar', 'mengajar', 'semuanya', 'sebutkan', 'detail', 'beliau', 'dia']) || count($narrowed) < count($prevItems));

            // Pastikan bukan sedang mencari nama BARU yang beda
            $possibleNewTerm = $this->extractPersonSearchTerm($q);
            $isAskingNewPerson = $possibleNewTerm !== '' && empty($this->searchPeopleByName($prevItems, $possibleNewTerm));

            if (!$isAskingNewPerson && ($isStudentFollowUp || $isTeacherFollowUp)) {
                $nextCtx = ['type' => $prevType, 'items' => array_slice($narrowed, 0, 5)];
                $snippet = $this->buildDirectoryPromptSnippet($prevType, $narrowed);

                if ($prevType === 'student') {
                    if ($asksGender && count($narrowed) === 1 && $narrowed[0]['gender'] !== '') {
                        $reply = "{$narrowed[0]['name']} berjenis kelamin {$narrowed[0]['gender']}"
                            . ($narrowed[0]['class'] !== '' ? " dan berada di kelas {$narrowed[0]['class']}." : '.');
                    } elseif (count($narrowed) === 1) {
                        $s = $narrowed[0];
                        $reply = $s['class'] !== ''
                            ? "{$s['name']} berada di kelas {$s['class']}" . ($s['major'] !== '' && !str_contains(mb_strtolower($s['class']), mb_strtolower($s['major'])) ? " jurusan {$s['major']}." : '.')
                            : "{$s['name']} tercatat sebagai siswa {$schoolName}, namun detail kelasnya belum diisi di panel admin.";
                    } else {
                        $parts = array_map(fn ($s) => $this->formatStudentDetail($s), array_slice($narrowed, 0, 4));
                        $reply = 'Ini daftar kelasnya: ' . implode('; ', $parts) . '.';
                    }
                } else {
                    $focus = $asksSubject ? 'subject' : ($asksPosition ? 'position' : ($asksHomeroom ? 'homeroom' : ($asksEdu ? 'education' : 'all')));
                    if (count($narrowed) === 1) {
                        $reply = $this->formatTeacherDetail($narrowed[0], $focus);
                    } else {
                        $parts = array_map(fn ($t) => $this->formatTeacherDetail($t, $focus), array_slice($narrowed, 0, 3));
                        $reply = implode(' ', $parts);
                    }
                }

                return [
                    'handled'        => true,
                    'reply'          => $reply,
                    'emotion'        => 'happy',
                    'next_context'   => $nextCtx,
                    'prompt_snippet' => $snippet,
                ];
            }
        }

        // B. Cek pencarian guru berdasarkan mapel / jabatan (cth: "siapa guru matematika?", "siapa wali kelas X?")
        if (preg_match('/\b(?:siapa(?:\s+saja)?|ada\s+(?:nggak|gak|ga)?)\s+(?:yang\s+)?(?:jadi\s+)?(?:guru|pengajar|ngajar|mengajar|wali\s+kelas)\s+([a-z0-9\s]{3,40})/u', $lower, $m)) {
            $topic = trim(preg_replace('/\b(?:di\s+sini|disini|di\s+sekolah|di\s+madrasah|ya|nih|dong|sih)\b.*$/u', '', $m[1]));
            if ($topic !== '' && !$this->containsAny($topic, ['namanya', 'bernama', 'nama'])) {
                $byTopic = [];
                foreach ($teachers as $t) {
                    $hay = mb_strtolower($t['subject'] . ' ' . $t['position'] . ' ' . $t['homeroom']);
                    if ($hay !== '' && str_contains($hay, $topic)) {
                        $byTopic[] = $t;
                    }
                }
                if (!empty($byTopic)) {
                    $nextCtx = ['type' => 'teacher', 'items' => array_slice($byTopic, 0, 5)];
                    $names = implode(', ', array_map(fn ($t) => $t['name'], array_slice($byTopic, 0, 4)));
                    $reply = count($byTopic) === 1
                        ? "Untuk {$topic}, gurunya adalah " . $this->formatTeacherDetail($byTopic[0], 'all')
                        : "Untuk {$topic}, tercatat ada {$names}. Mau tahu detail salah satunya?";

                    return [
                        'handled'        => true,
                        'reply'          => $reply,
                        'emotion'        => 'happy',
                        'next_context'   => $nextCtx,
                        'prompt_snippet' => $this->buildDirectoryPromptSnippet('teacher', $byTopic),
                    ];
                }
            }
        }

        // C. Pencarian Siswa / Guru berdasarkan nama
        $searchTerm = $this->extractPersonSearchTerm($q);
        $explicitNameAsk = $this->containsAny($lower, ['namanya', 'bernama', 'ada nggak', 'ada gak', 'ada ga', 'apakah ada', 'kenal', 'siapa']);

        if ($searchTerm !== '' && ($mentionsStudent || $mentionsTeacher || $explicitNameAsk || $asksClass || $asksSubject)) {
            $studentMatches = ($mentionsTeacher && !$mentionsStudent) ? [] : $this->searchPeopleByName($students, $searchTerm);
            $teacherMatches = ($mentionsStudent && !$mentionsTeacher) ? [] : $this->searchPeopleByName($teachers, $searchTerm);

            // 1. Ditemukan di data siswa
            if (!empty($studentMatches) && (empty($teacherMatches) || $mentionsStudent || $asksClass)) {
                $nextCtx = ['type' => 'student', 'items' => array_slice($studentMatches, 0, 5)];
                $snippet = $this->buildDirectoryPromptSnippet('student', $studentMatches);
                $count = count($studentMatches);

                if ($asksDetail) {
                    if ($count === 1) {
                        $s = $studentMatches[0];
                        $reply = $s['class'] !== ''
                            ? "{$s['name']} berada di kelas {$s['class']}" . ($s['major'] !== '' && !str_contains(mb_strtolower($s['class']), mb_strtolower($s['major'])) ? " jurusan {$s['major']}." : '.')
                            : "{$s['name']} tercatat sebagai siswa {$schoolName}, tapi detail kelasnya belum diisi di panel admin.";
                    } else {
                        $parts = array_map(fn ($s) => $this->formatStudentDetail($s), array_slice($studentMatches, 0, 4));
                        $reply = "Ada {$count} siswa bernama {$searchTerm}: " . implode('; ', $parts) . '.';
                    }
                } else {
                    if ($count === 1) {
                        $reply = "Ada! Di {$schoolName} ada siswa bernama {$studentMatches[0]['name']}. Mau tahu dia kelas berapa?";
                    } elseif ($count <= 4) {
                        $names = implode(', ', array_map(fn ($s) => $s['name'], $studentMatches));
                        $reply = "Ada {$count} siswa dengan nama {$searchTerm}, yaitu {$names}. Kamu mau cek kelas yang mana, atau aku sebutkan semuanya?";
                    } else {
                        $sample = implode(', ', array_map(fn ($s) => $s['name'], array_slice($studentMatches, 0, 3)));
                        $reply = "Ada {$count} siswa dengan nama {$searchTerm}, di antaranya {$sample}, dan lainnya. Coba sebutkan nama lebih lengkap biar {$botName} cek kelasnya!";
                    }
                }

                return [
                    'handled'        => true,
                    'reply'          => $reply,
                    'emotion'        => 'happy',
                    'next_context'   => $nextCtx,
                    'prompt_snippet' => $snippet,
                ];
            }

            // 2. Ditemukan di data guru
            if (!empty($teacherMatches)) {
                $nextCtx = ['type' => 'teacher', 'items' => array_slice($teacherMatches, 0, 5)];
                $snippet = $this->buildDirectoryPromptSnippet('teacher', $teacherMatches);
                $count = count($teacherMatches);
                $focus = $asksSubject ? 'subject' : ($asksPosition ? 'position' : ($asksHomeroom ? 'homeroom' : ($asksEdu ? 'education' : 'all')));

                if ($asksDetail) {
                    if ($count === 1) {
                        $reply = $this->formatTeacherDetail($teacherMatches[0], $focus);
                    } else {
                        $parts = array_map(fn ($t) => $this->formatTeacherDetail($t, $focus), array_slice($teacherMatches, 0, 3));
                        $reply = "Ada {$count} guru dengan nama {$searchTerm}: " . implode(' ', $parts);
                    }
                } else {
                    if ($count === 1) {
                        $reply = "Ada! {$teacherMatches[0]['name']} terdaftar sebagai guru dan tendik di {$schoolName}. Mau tahu beliau mengajar apa atau jabatannya?";
                    } else {
                        $names = implode(', ', array_map(fn ($t) => $t['name'], array_slice($teacherMatches, 0, 4)));
                        $reply = "Ada {$count} guru/tendik dengan nama {$searchTerm}, yaitu {$names}. Mau tahu salah satunya mengajar apa?";
                    }
                }

                return [
                    'handled'        => true,
                    'reply'          => $reply,
                    'emotion'        => 'happy',
                    'next_context'   => $nextCtx,
                    'prompt_snippet' => $snippet,
                ];
            }

            // 3. Penanya jelas bertanya nama siswa/guru tapi tidak ditemukan di database
            if ($mentionsStudent || $mentionsTeacher || $this->containsAny($lower, ['namanya', 'bernama'])) {
                $who = $mentionsTeacher ? 'guru atau tendik' : ($mentionsStudent ? 'siswa' : 'siswa maupun guru');
                return [
                    'handled'        => true,
                    'reply'          => "Hmm, di data {$schoolName} belum ditemukan {$who} dengan nama {$searchTerm}. Coba sebutkan nama lengkap atau ejaan lainnya ya!",
                    'emotion'        => 'thinking',
                    'next_context'   => null,
                    'prompt_snippet' => "Pencarian {$who} bernama '{$searchTerm}': TIDAK DITEMUKAN di data madrasah.",
                ];
            }
        }

        return ['handled' => false, 'next_context' => null, 'prompt_snippet' => ''];
    }

    // =========================================================================
    // AGENDA & PENGUMUMAN
    // =========================================================================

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

        $asksUniform    = $this->containsAny($lower, ['seragam', 'baju', 'pakaian', 'pakai apa', 'kostum', 'dress code']);
        $asksAgendaList = $this->containsAny($lower, ['acara', 'agenda', 'kegiatan', 'pengumuman', 'jadwal', 'ada apa', 'info terbaru']);
        $asksWeek       = $this->containsAny($lower, ['minggu ini', 'pekan ini']);
        $asksWhen       = $this->containsAny($lower, ['kapan', 'tanggal berapa', 'tgl berapa', 'hari apa sih']);

        // A. Seragam (prioritas seragam khusus agenda pada tanggal tsb -> seragam rutin)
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

        // B. Agenda pada tanggal tertentu
        if ($dateInfo && ($asksAgendaList || $this->containsAny($lower, ['libur', 'rapat', 'ujian', 'upacara', 'perpisahan', 'masuk']))) {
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

        // C. Agenda minggu ini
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

        // D. Cari agenda berdasarkan kata kunci (cth: "kapan masuk sekolah lagi?", "kapan perpisahan?")
        $genericWords = [
            'apa', 'saja', 'siapa', 'dimana', 'mana', 'kapan', 'berapa', 'bagaimana', 'kenapa',
            'mengapa', 'apakah', 'adalah', 'untuk', 'yang', 'dan', 'atau', 'di', 'ke', 'dari',
            'pada', 'dengan', 'ini', 'itu', 'ya', 'yah', 'nih', 'dong', 'ema', 'emu', 'hai',
            'halo', 'mau', 'bisa', 'ada', 'tanggal', 'tgl', 'hari', 'bulan', 'tahun', 'besok',
            'lusa', 'acara', 'agenda', 'kegiatan', 'pengumuman', 'jadwal', 'info', 'tahu',
            'madrasah', 'sekolah', 'siswa', 'kelas', 'seragam', 'baju', 'pakaian', 'pakai',
            'minggu', 'depan', 'sekarang', 'tentang', 'soal', 'nanti', 'lagi', 'kembali',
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

        // E. Pertanyaan umum "ada agenda / pengumuman apa?"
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

    // =========================================================================
    // UTILITAS WAKTU, AI PARSER, & FALLBACK LOKAL
    // =========================================================================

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

        // 1. Sapaan waktu WIB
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
                    'emotion'        => 'playful',
                    'entity_context' => null,
                ];
            }

            return [
                'reply' => $this->pick([
                    "Selamat {$t['period']} juga! Sekarang pukul {$t['clock']} WIB. Ada yang mau ditanyain seputar {$d['schoolName']}?",
                    "Selamat {$t['period']}! Senang banget disapa tepat waktu nih. Yuk, mau ngobrol atau tanya info madrasah?",
                ]),
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }

        // 2. Pencarian Siswa & Guru + Obrolan Lanjutan (kelas berapa, ngajar apa, dll.)
        $dir = $d['directoryResult'] ?? ['handled' => false];
        if (!empty($dir['handled'])) {
            return [
                'reply'          => $dir['reply'],
                'emotion'        => $dir['emotion'] ?? 'happy',
                'entity_context' => $dir['next_context'] ?? null,
            ];
        }

        // 3. Agenda, Pengumuman, & Override Seragam Khusus
        $agendaHit = $this->handleAgendaOrUniformQuery($q, $d['agendas'] ?? [], $d, $today);
        if ($agendaHit !== null) {
            $agendaHit['entity_context'] = null;
            return $agendaHit;
        }

        // 4. Jam, hari, dan tanggal WIB
        if ($this->containsAny($lower, ['jam berapa', 'pukul berapa'])) {
            return [
                'reply'          => "Sekarang pukul {$t['clock']} WIB waktu {$t['period']}, hari {$t['day']} tanggal {$t['date']}.",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['besok hari apa', 'hari apa besok'])) {
            return [
                'reply'          => "Kalau sekarang hari {$t['day']}, berarti besok hari {$t['tomorrow']} dong! Jangan sampai salah jadwal ya.",
                'emotion'        => 'playful',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['hari apa', 'tanggal berapa'])) {
            return [
                'reply'          => "Sekarang hari {$t['day']}, tanggal {$t['date']} pukul {$t['clock']} WIB.",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }

        // 5. Pengetahuan Tambahan (cocok >= 2 kata kunci)
        $extraStrong = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 2);
        if ($extraStrong !== null) {
            $extraStrong['entity_context'] = null;
            return $extraStrong;
        }

        // 6. Data resmi madrasah
        if (str_contains($lower, 'visi') && $d['vision'] !== '') {
            return [
                'reply'          => "Visi {$d['schoolName']} adalah: " . preg_replace('/\s+/', ' ', $d['vision']),
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if (str_contains($lower, 'misi') && $d['mission'] !== '') {
            $cleanMission = preg_replace('/(?:^|\s)-\s*/', ' ', $d['mission']);
            $cleanMission = trim(preg_replace('/\s+/', ' ', $cleanMission));
            return [
                'reply'          => "Misi {$d['schoolName']} di antaranya: {$cleanMission}",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['sejarah', 'berdiri', 'didirikan']) && $d['history'] !== '') {
            return [
                'reply'          => preg_replace('/\s+/', ' ', $d['history']),
                'emotion'        => 'neutral',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['alamat', 'lokasi', 'di mana', 'dimana']) && $d['address'] !== '') {
            return [
                'reply'          => "{$d['schoolName']} beralamat di {$d['address']}.",
                'emotion'        => 'happy',
                'entity_context' => null,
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
                    'reply'          => "Kamu bisa menghubungi {$d['schoolName']} melalui " . implode(' atau ', $parts) . '.',
                    'emotion'        => 'happy',
                    'entity_context' => null,
                ];
            }
        }
        if ($this->containsAny($lower, ['siswa', 'murid'])) {
            return [
                'reply'          => "Saat ini jumlah peserta didik di {$d['schoolName']} tercatat sebanyak {$d['studentCount']} siswa. Kalau mau cek nama siswa tertentu, langsung sebut aja ya!",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['guru', 'tendik'])) {
            return [
                'reply'          => "Di {$d['schoolName']} terdapat {$d['teacherCount']} guru dan tenaga kependidikan. Kamu juga bisa tanya nama guru tertentu beserta mata pelajarannya!",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if (str_contains($lower, 'kepala')) {
            return [
                'reply'          => "Kepala Madrasah {$d['schoolName']} adalah {$d['headmaster']}.",
                'emotion'        => 'neutral',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['ekskul', 'ekstrakurikuler'])) {
            $list = $d['ekskulNames'] ? " di antaranya {$d['ekskulNames']}" : '';
            return [
                'reply'          => "Kami memiliki {$d['ekskulCount']} kegiatan ekstrakurikuler{$list}.",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if (str_contains($lower, 'akreditasi')) {
            return [
                'reply'          => "Alhamdulillah, {$d['schoolName']} telah terakreditasi {$d['accreditation']}.",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['ppdb', 'daftar'])) {
            return [
                'reply'          => "Untuk pendaftaran siswa baru, silakan klik menu PPDB Online di halaman utama website kami ya!",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }

        // 7. Pengetahuan tambahan cocok 1 kata kunci
        $extraSingle = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 1);
        if ($extraSingle !== null) {
            $extraSingle['entity_context'] = null;
            return $extraSingle;
        }

        // 8. Candaan & obrolan santai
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
                'reply'          => "Siap, makasih sudah ngobrol sama {$botName}! Kapan-kapan panggil lagi ya.",
                'emotion'        => 'happy',
                'end_chat'       => true,
                'entity_context' => null,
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
                'reply'          => "Waalaikumsalam warahmatullahi wabarakatuh! Aku {$botName}, ada yang bisa dibantu {$t['period']} ini?",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }
        if ($this->containsAny($lower, ['halo', 'hai', 'hey', 'siapa kamu', 'siapa nama'])) {
            return [
                'reply'          => "Halo! Aku {$botName}, maskot AI {$d['schoolName']}. Kamu bisa tanya agenda, seragam, cek nama siswa atau guru, sampai sekadar bercanda!",
                'emotion'        => 'happy',
                'entity_context' => null,
            ];
        }

        return null;
    }
}
