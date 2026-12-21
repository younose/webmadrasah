<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EmaEmuController extends Controller
{
    // Menampilkan halaman layar penuh (Kiosk) EMA & EMU
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        return view('ema-emu', compact('settings'));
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
        ];

        // Rapikan riwayat obrolan terakhir agar AI nyambung saat diajak ngobrol beruntun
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

        // 2. Otak AI Gemini (dengan konteks waktu WIB, riwayat obrolan, dan cadangan model)
        if (!empty($apiKey)) {
            $personaStyle = $persona === 'emu'
                ? 'santai, asik, jenaka tapi tetap sopan dan keren'
                : 'ramah, ceria, hangat, sedikit usil dengan sopan';

            $systemPrompt = "Kamu adalah {$botName}, maskot robot AI resmi milik {$schoolName}. "
                . "Kepribadianmu: {$personaStyle}. "
                . "Gaya bicaramu natural seperti teman ngobrol di lobi madrasah (tidak kaku), singkat (maksimal 2-3 kalimat agar enak dibacakan suara), dan jangan memakai simbol bintang, bullet, atau markdown.\n"
                . "Waktu sekarang (WIB): {$timeInfo['full']}.\n"
                . "ATURAN KECERDASAN & HUMOR:\n"
                . "- Jika sapaan waktu lawan bicara tidak cocok dengan jam WIB sekarang (contoh: bilang selamat pagi padahal sudah malam), balas dengan candaan ringan sambil menyebut waktu aslinya.\n"
                . "- Jika pertanyaan ngaco, iseng, bercanda, atau di luar topik madrasah, jangan kaku menolak—tanggapi secara kreatif, lucu, sopan, dan nyambung.\n"
                . "- Jika ditanya fakta resmi madrasah, jawab akurat berdasarkan data berikut (jangan mengarang angka).\n"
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
                . ($extraKnowledge !== '' ? "- Info Tambahan: {$extraKnowledge}\n" : '')
                . $historyBlock
                . "\nATURAN WAJIB: Awali jawabanmu dengan salah satu tag emosi ini: [SENANG], [BERCANDA], [RAMAH], [MIKIR], atau [SEDIH]. "
                . "Contoh: [BERCANDA] Walah, ini sudah malam jam {$timeInfo['clock']} WIB lho, bukan pagi lagi!";

            // Model utama + cadangan (timeout 12 detik per model)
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

        // 3. Fallback Lokal Cerdas (sadar waktu WIB, baca Pengetahuan Tambahan, dan bisa bercanda)
        $local = $this->localAnswer($question, $botName, $schoolData, $timeInfo);
        if ($local !== null) {
            $local['model_status'] = $modelStatus;
            return response()->json($local);
        }

        if ($apiBusy) {
            $busyReplies = [
                "Waduh, pertanyaanmu unik nih sampai otak AI {$botName} lagi ngantri sebentar di server. Coba ulangi beberapa detik lagi, atau tanya seputar madrasah dulu ya!",
                "Haha, server AI {$botName} lagi rame banget nih jam {$timeInfo['clock']} WIB. Sabar sebentar lalu coba tanya lagi, atau ngobrol info sekolah dulu yuk!",
                "Ups, koneksi otak panjangku lagi padat antrean sementara nih. Sambil nunggu, {$botName} tetap siap jawab info siswa, guru, visi, misi, atau seragam kok!",
            ];

            return response()->json([
                'reply'        => $this->pick($busyReplies),
                'emotion'      => 'playful',
                'model_status' => $modelStatus,
            ]);
        }

        $fallbackReplies = [
            "Haha, pertanyaanmu bikin sirkuit {$botName} mikir keras nih! Aku paling jago soal visi, misi, sejarah, siswa, guru, ekskul, atau jam dan seragam sekolah.",
            "Waduh, aku {$botName} belum nangkep maksudnya nih. Coba tanya dengan kalimat lain atau soal info {$schoolName} ya!",
        ];

        return response()->json([
            'reply'        => $this->pick($fallbackReplies),
            'emotion'      => 'thinking',
            'model_status' => $modelStatus,
        ]);
    }

    private function getCurrentTimeWib(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $dayNames = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        $monthNames = [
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

        $dayName = $dayNames[$now->dayOfWeek];
        $tomorrowName = $dayNames[($now->dayOfWeek + 1) % 7];
        $dateStr = $now->day . ' ' . $monthNames[$now->month] . ' ' . $now->year;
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

    private function localAnswer(string $q, string $botName, array $d, array $t): ?array
    {
        $lower = trim(mb_strtolower($q));
        $clean = trim(preg_replace('/[^a-z0-9\s]+/u', ' ', $lower));

        // 1. Sapaan waktu (cek apakah cocok atau kebalik dengan jam WIB asli!)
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

        // 2. Pertanyaan jam, hari, dan tanggal real-time WIB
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

        // 3. Prioritaskan Pengetahuan Tambahan jika cocok >= 2 kata kunci (cth: seragam + senin)
        $extraStrong = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 2);
        if ($extraStrong !== null) {
            return $extraStrong;
        }

        // 4. Data resmi madrasah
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

        // 5. Pengetahuan tambahan cocok 1 kata kunci (cth: "seragam apa?")
        $extraSingle = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 1);
        if ($extraSingle !== null) {
            return $extraSingle;
        }

        // 6. Candaan, obrolan santai, & respon pertanyaan ngaco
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
                'reply'   => "Halo! Aku {$botName}, maskot AI {$d['schoolName']}. Langsung ngobrol aja, mau tanya info madrasah atau sekadar bercanda juga boleh!",
                'emotion' => 'happy',
            ];
        }

        return null;
    }
}
