<?php

namespace App\Http\Controllers;

use App\Models\Setting;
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
        ]);

        $question = trim($request->input('question'));
        $persona  = $request->input('persona', 'ema');
        $botName  = $persona === 'emu' ? 'EMU' : 'EMA';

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
        $history        = trim($settings['history'] ?? '');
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
            'history'        => $history,
            'address'        => $address,
            'phone'          => $phone,
            'email'          => $email,
            'extraKnowledge' => $extraKnowledge,
        ];

        $apiBusy = false;
        $modelStatus = [];

        // 2. Jika Gemini API Key sudah diisi, pakai otak AI Gemini (dengan cadangan model otomatis)
        if (!empty($apiKey)) {
            $systemPrompt = "Kamu adalah {$botName}, maskot robot AI resmi milik {$schoolName}. "
                . "Gaya bicaramu ramah, hangat, luwes seperti teman bicara yang cerdas (tidak kaku), dan singkat (maksimal 2-3 kalimat agar enak didengar saat dibacakan suara). "
                . "Jangan gunakan format bintang, bullet, atau markdown.\n"
                . "Data resmi madrasah saat ini:\n"
                . "- Nama Madrasah: {$schoolName}\n"
                . "- Kepala Madrasah: {$headmaster}\n"
                . "- Jumlah Peserta Didik: {$studentCount} siswa\n"
                . "- Jumlah Guru & Tendik: {$teacherCount} orang\n"
                . "- Akreditasi: {$accreditation}\n"
                . "- Ekstrakurikuler ({$ekskulCount}): {$ekskulNames}\n"
                . "- Visi: " . ($vision ?: '-') . "\n"
                . "- Misi: " . ($mission ?: '-') . "\n"
                . "- Sejarah: " . ($history ?: '-') . "\n"
                . "- Alamat: " . ($address ?: '-') . "\n"
                . "- Kontak/WA: " . ($phone ?: '-') . "\n"
                . "- Email: " . ($email ?: '-') . "\n"
                . ($extraKnowledge !== '' ? "- Info Tambahan: {$extraKnowledge}\n" : '')
                . "\nATURAN WAJIB: Awali jawabanmu dengan salah satu tag emosi ini: [SENANG], [RAMAH], [MIKIR], atau [SEDIH]. "
                . "Contoh: [SENANG] Halo! Visi madrasah kami adalah...";

            // Model utama + cadangan (timeout 12 detik per model agar tetap aman di batas eksekusi PHP hosting)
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
                            'input' => $systemPrompt . "\n\nPertanyaan: " . $question,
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

        // 3. Fallback Lokal (sekarang ikut membaca Pengetahuan Tambahan)
        $local = $this->localAnswer($question, $botName, $schoolData);
        if ($local !== null) {
            $local['model_status'] = $modelStatus;
            return response()->json($local);
        }

        if ($apiBusy) {
            return response()->json([
                'reply'        => "Maaf ya, server AI {$botName} lagi padat antrean sebentar nih. Coba ulangi pertanyaanmu beberapa detik lagi, atau tanya dulu seputar visi, misi, sejarah, alamat, siswa, guru, ekskul, atau info tambahan madrasah!",
                'emotion'      => 'sad',
                'model_status' => $modelStatus,
            ]);
        }

        return response()->json([
            'reply'        => "Maaf, aku {$botName} belum paham pertanyaan itu. Coba tanyakan tentang visi, misi, sejarah, alamat, jumlah siswa, guru, ekskul, kepala madrasah, atau akreditasi ya!",
            'emotion'      => 'sad',
            'model_status' => $modelStatus,
        ]);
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
        }

        $cleanText = str_replace(['[SENANG]', '[RAMAH]', '[MIKIR]', '[SEDIH]'], '', $text);
        $cleanText = preg_replace('/[*#`]+/', '', $cleanText);
        $cleanText = trim(preg_replace('/\s+/', ' ', $cleanText));

        return ['reply' => $cleanText, 'emotion' => $emotion];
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

        $qClean = preg_replace('/[^a-z0-9\s]+/', ' ', mb_strtolower($q));
        $qWords = array_values(array_unique(array_filter(
            preg_split('/\s+/', trim($qClean)),
            fn ($w) => mb_strlen($w) >= 3 && !in_array($w, $stopWords, true)
        )));

        if (empty($qWords)) {
            return null;
        }

        // Pecah per baris atau kalimat agar yang dijawab cuma info yang relevan
        $chunks = preg_split('/[\r\n]+|(?<=[.!?])\s+/', trim($extraKnowledge));
        $bestChunk = null;
        $bestScore = 0;

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            $chunkClean = preg_replace('/[^a-z0-9\s]+/', ' ', mb_strtolower($chunk));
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

    private function localAnswer(string $q, string $botName, array $d): ?array
    {
        $lower = mb_strtolower($q);

        // Prioritaskan Pengetahuan Tambahan jika cocok >= 2 kata kunci (misal: seragam + senin + selasa)
        $extraStrong = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 2);
        if ($extraStrong !== null) {
            return $extraStrong;
        }

        if (str_contains($lower, 'visi')) {
            if ($d['vision'] !== '') {
                return [
                    'reply'   => "Visi {$d['schoolName']} adalah: " . preg_replace('/\s+/', ' ', $d['vision']),
                    'emotion' => 'happy',
                ];
            }
        }
        if (str_contains($lower, 'misi')) {
            if ($d['mission'] !== '') {
                $cleanMission = preg_replace('/(?:^|\s)-\s*/', ' ', $d['mission']);
                $cleanMission = trim(preg_replace('/\s+/', ' ', $cleanMission));
                return [
                    'reply'   => "Misi {$d['schoolName']} di antaranya: {$cleanMission}",
                    'emotion' => 'happy',
                ];
            }
        }
        if (str_contains($lower, 'sejarah') || str_contains($lower, 'berdiri') || str_contains($lower, 'didirikan')) {
            if ($d['history'] !== '') {
                return [
                    'reply'   => preg_replace('/\s+/', ' ', $d['history']),
                    'emotion' => 'neutral',
                ];
            }
        }
        if (str_contains($lower, 'alamat') || str_contains($lower, 'lokasi') || str_contains($lower, 'di mana') || str_contains($lower, 'dimana')) {
            if ($d['address'] !== '') {
                return [
                    'reply'   => "{$d['schoolName']} beralamat di {$d['address']}.",
                    'emotion' => 'happy',
                ];
            }
        }
        if (
            str_contains($lower, 'kontak') ||
            str_contains($lower, 'telepon') ||
            str_contains($lower, 'telp') ||
            str_contains($lower, 'whatsapp') ||
            str_contains($lower, 'email') ||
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
        if (str_contains($lower, 'siswa') || str_contains($lower, 'murid')) {
            return [
                'reply'   => "Saat ini jumlah peserta didik di {$d['schoolName']} tercatat sebanyak {$d['studentCount']} siswa.",
                'emotion' => 'happy',
            ];
        }
        if (str_contains($lower, 'guru') || str_contains($lower, 'tendik')) {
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
        if (str_contains($lower, 'ekskul') || str_contains($lower, 'ekstrakurikuler')) {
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
        if (str_contains($lower, 'ppdb') || str_contains($lower, 'daftar')) {
            return [
                'reply'   => "Untuk pendaftaran siswa baru, silakan klik menu PPDB Online di halaman utama website kami ya!",
                'emotion' => 'happy',
            ];
        }

        // Jika cocok 1 kata kunci saja di Pengetahuan Tambahan (misal: "seragam apa?")
        $extraSingle = $this->searchExtraKnowledge($q, $d['extraKnowledge'] ?? '', 1);
        if ($extraSingle !== null) {
            return $extraSingle;
        }

        if (str_contains($lower, 'halo') || str_contains($lower, 'hai') || str_contains($lower, 'assalam') || str_contains($lower, 'siapa')) {
            return [
                'reply'   => "Halo! Aku {$botName}, asisten pintar {$d['schoolName']}. Kamu bisa tanya tentang visi, misi, sejarah, jumlah siswa, guru, ekskul, akreditasi, atau PPDB.",
                'emotion' => 'happy',
            ];
        }

        return null;
    }
}
