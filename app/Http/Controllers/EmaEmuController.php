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
        $vision         = $settings['vision'] ?? '-';
        $mission        = $settings['mission'] ?? '-';
        $history        = $settings['history'] ?? '-';
        $address        = $settings['address'] ?? '-';
        $phone          = $settings['phone'] ?? '-';
        $extraKnowledge = $settings['ema_emu_knowledge'] ?? '';

        $apiKey = !empty($settings['gemini_api_key']) ? trim($settings['gemini_api_key']) : env('GEMINI_API_KEY');

        // 2. Jika Gemini API Key sudah diisi, pakai otak AI Gemini
        if (!empty($apiKey)) {
            $systemPrompt = "Kamu adalah {$botName}, maskot robot AI resmi milik {$schoolName}. "
                . "Gaya bicaramu ramah, hangat, luwes seperti teman bicara yang cerdas (tidak kaku), dan singkat (maksimal 2-3 kalimat agar enak didengar saat dibacakan suara).\n"
                . "Data resmi madrasah saat ini:\n"
                . "- Nama Madrasah: {$schoolName}\n"
                . "- Kepala Madrasah: {$headmaster}\n"
                . "- Jumlah Peserta Didik: {$studentCount} siswa\n"
                . "- Jumlah Guru & Tendik: {$teacherCount} orang\n"
                . "- Akreditasi: {$accreditation}\n"
                . "- Ekstrakurikuler ({$ekskulCount}): {$ekskulNames}\n"
                . "- Visi: {$vision}\n"
                . "- Misi: {$mission}\n"
                . "- Sejarah: {$history}\n"
                . "- Alamat: {$address}\n"
                . "- Kontak/WA: {$phone}\n"
                . ($extraKnowledge ? "- Info Tambahan: {$extraKnowledge}\n" : "")
                . "\nATURAN WAJIB: Awali jawabanmu dengan salah satu tag emosi ini: [SENANG], [RAMAH], [MIKIR], atau [SEDIH]. "
                . "Contoh: [SENANG] Halo! Visi madrasah kami adalah...";

                          try {
                $response = Http::timeout(20)
                    ->withHeaders([
                        'Content-Type'   => 'application/json',
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                        'model' => 'gemini-4-hydrogen',
                        'input' => $systemPrompt . "\n\nPertanyaan: " . $question,
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    $rawText = '';

                    if (!empty($json['outputs']) && is_array($json['outputs'])) {
                        foreach ($json['outputs'] as $out) {
                            if (!empty($out['text'])) {
                                $rawText .= $out['text'];
                            } elseif (!empty($out['parts'][0]['text'])) {
                                $rawText .= $out['parts'][0]['text'];
                            }
                        }
                    } elseif (!empty($json['candidates'][0]['content']['parts'][0]['text'])) {
                        $rawText = $json['candidates'][0]['content']['parts'][0]['text'];
                    }

                    if (trim($rawText) !== '') {
                        return response()->json($this->parseEmotion($rawText));
                    }

                    $safeBody = str_replace($apiKey, '***', $response->body());
                    return response()->json([
                        'reply'   => '[DEBUG 200 JSON] ' . substr($safeBody, 0, 300),
                        'emotion' => 'thinking',
                    ]);
                }

                $safeBody = str_replace($apiKey, '***', $response->body());
                return response()->json([
                    'reply'   => '[DEBUG HTTP ' . $response->status() . '] ' . substr($safeBody, 0, 300),
                    'emotion' => 'sad',
                ]);
            } catch (\Throwable $e) {
                $safeMsg = str_replace($apiKey, '***', $e->getMessage());
                return response()->json([
                    'reply'   => '[DEBUG ERR] ' . $safeMsg,
                    'emotion' => 'sad',
                ]);
            }
        } else {
            return response()->json([
                'reply'   => '[DEBUG] API Key masih kosong / belum tersimpan di database.',
                'emotion' => 'sad',
            ]);
        }

        
                // 3. Fallback Lokal (Tetap jalan walaupun belum pasang API Key)
        return response()->json($this->localAnswer($question, $botName, [
            'schoolName'    => $schoolName,
            'headmaster'    => $headmaster,
            'studentCount'  => $studentCount,
            'teacherCount'  => $teacherCount,
            'ekskulCount'   => $ekskulCount,
            'ekskulNames'   => $ekskulNames,
            'accreditation' => $accreditation,
        ]));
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

        $cleanText = trim(str_replace(['[SENANG]', '[RAMAH]', '[MIKIR]', '[SEDIH]'], '', $text));
        return ['reply' => $cleanText, 'emotion' => $emotion];
    }

    private function localAnswer(string $q, string $botName, array $d): array
    {
        $lower = mb_strtolower($q);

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
                'reply'   => "Kepala Madrasah {$d['schoolName']} adalah Bapak {$d['headmaster']}.",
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
        if (str_contains($lower, 'halo') || str_contains($lower, 'hai') || str_contains($lower, 'siapa')) {
            return [
                'reply'   => "Halo! Aku {$botName}, asisten pintar {$d['schoolName']}. Kamu bisa tanya tentang jumlah siswa, guru, ekstrakurikuler, akreditasi, atau PPDB.",
                'emotion' => 'happy',
            ];
        }

        return [
            'reply'   => "Maaf, aku {$botName} belum paham pertanyaan itu. Coba tanyakan tentang jumlah siswa, guru, ekskul, kepala madrasah, atau akreditasi ya!",
            'emotion' => 'sad',
        ];
    }
}
