<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\PortalApp;
use App\Models\Post;
use App\Models\Gallery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    private function isSuperAdmin(): bool
    {
        return Auth::check() && Auth::id() === 1;
    }

    private function getUserPermissions(?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();
        if ($userId === 1) {
            return ['settings', 'ppdb', 'graduation', 'literacy', 'students', 'teachers', 'accreditation', 'extracurriculars', 'apps', 'posts', 'galleries', 'staff'];

        }
        $allPerms = json_decode(Setting::getVal('staff_permissions', '{}'), true) ?: [];
        return $allPerms[$userId] ?? [];
    }

    private function authorizeModule(string $module): void
    {
        if (!in_array($module, $this->getUserPermissions())) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses menu ini.');
        }
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function dashboard(Request $request)
    {
        $permissions = $this->getUserPermissions();
        $isSuperAdmin = $this->isSuperAdmin();

        $defaultTab = $permissions[0] ?? 'settings';
        $tab = $request->get('tab', $defaultTab);

        if (!in_array($tab, $permissions) && !$isSuperAdmin) {
            $tab = $defaultTab;
        }

        $settings = Setting::pluck('value', 'key')->toArray();
        $apps = PortalApp::orderBy('order')->get();
        $posts = Post::latest()->get();
        $galleries = Gallery::latest()->get();

        $students = json_decode($settings['data_students'] ?? '[]', true) ?: [];
        $teachers = json_decode($settings['data_teachers'] ?? '[]', true) ?: [];
        $extracurriculars = json_decode($settings['data_extracurriculars'] ?? '[]', true) ?: [];
        $ppdbList = json_decode($settings['data_ppdb'] ?? '[]', true) ?: [];
        $graduations = json_decode($settings['data_graduations'] ?? '[]', true) ?: [];
        $literacies = json_decode($settings['data_literacy'] ?? '[]', true) ?: [];



        $staffUsers = $isSuperAdmin ? User::where('id', '!=', 1)->get() : collect();
        $allStaffPerms = json_decode($settings['staff_permissions'] ?? '{}', true) ?: [];

        return view('admin.dashboard', compact(
            'tab', 'permissions', 'isSuperAdmin', 'settings', 'apps', 'posts', 'galleries',
            'students', 'teachers', 'extracurriculars', 'ppdbList', 'graduations', 'literacies', 'staffUsers', 'allStaffPerms'
        ));

    }

    public function updateSettings(Request $request)
    {
        $this->authorizeModule('settings');

        $request->validate([
            'school_logo' => 'nullable|image|max:2048',
            'hero_bg' => 'nullable|image|max:5120',
            'headmaster_photo' => 'nullable|image|max:4096',
        ]);

        $keys = [
            'school_name', 'tagline', 'default_theme', 'address', 'phone', 'email',
            'stat_students', 'stat_teachers', 'stat_accred', 'stat_ekskul',
            'vision', 'mission', 'history', 'maps_embed',
            'gemini_api_key', 'ema_emu_knowledge',
            'headmaster_name', 'headmaster_nip', 'headmaster_quote'
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::setVal($key, $request->input($key));
            }
        }

        if ($request->hasFile('school_logo')) {
            if ($old = Setting::getVal('school_logo')) Storage::disk('public')->delete($old);
            Setting::setVal('school_logo', $request->file('school_logo')->store('settings', 'public'));
        }

        if ($request->hasFile('hero_bg')) {
            if ($old = Setting::getVal('hero_bg')) Storage::disk('public')->delete($old);
            Setting::setVal('hero_bg', $request->file('hero_bg')->store('settings', 'public'));
        }

        if ($request->hasFile('headmaster_photo')) {
            if ($old = Setting::getVal('headmaster_photo')) Storage::disk('public')->delete($old);
            Setting::setVal('headmaster_photo', $request->file('headmaster_photo')->store('settings', 'public'));
        }

        return redirect()->route('admin.dashboard', ['tab' => 'settings'])
            ->with('success', 'Pengaturan website berhasil disimpan!');
    }

    // ==================== PORTAL APLIKASI ====================
    public function storeApp(Request $request)
    {
        $this->authorizeModule('apps');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'url' => 'required|string|max:255',
            'icon' => 'nullable|string|max:100',
            'badge' => 'required|string|max:50',
            'order' => 'nullable|integer',
        ]);
        $data['icon'] = $data['icon'] ?: 'fa-solid fa-globe';
        $data['order'] = $data['order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);
        PortalApp::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'apps'])->with('success', 'Aplikasi berhasil ditambahkan!');
    }

    public function updateApp(Request $request, PortalApp $app)
    {
        $this->authorizeModule('apps');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'url' => 'required|string|max:255',
            'icon' => 'nullable|string|max:100',
            'badge' => 'required|string|max:50',
            'order' => 'nullable|integer',
        ]);
        $data['icon'] = $data['icon'] ?: 'fa-solid fa-globe';
        $data['order'] = $data['order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $app->update($data);

        return redirect()->route('admin.dashboard', ['tab' => 'apps'])->with('success', 'Aplikasi diperbarui!');
    }

    public function destroyApp(PortalApp $app)
    {
        $this->authorizeModule('apps');
        $app->delete();
        return redirect()->route('admin.dashboard', ['tab' => 'apps'])->with('success', 'Aplikasi dihapus.');
    }

    // ==================== BERITA ====================
    public function storePost(Request $request)
    {
        $this->authorizeModule('posts');
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => 'required|string|max:50',
            'content' => 'required|string',
            'image' => 'nullable|image|max:3072',
        ]);
        $data['slug'] = Str::slug($data['title']) . '-' . time();
        $data['is_published'] = true;
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('posts', 'public');
        }
        Post::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'posts'])->with('success', 'Berita dipublikasikan!');
    }

    public function destroyPost(Post $post)
    {
        $this->authorizeModule('posts');
        if ($post->image) Storage::disk('public')->delete($post->image);
        $post->delete();
        return redirect()->route('admin.dashboard', ['tab' => 'posts'])->with('success', 'Berita dihapus.');
    }

    // ==================== GALERI ====================
    public function storeGallery(Request $request)
    {
        $this->authorizeModule('galleries');
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'category' => 'required|string|max:50',
            'image' => 'required|image|max:4096',
        ]);
        $data['image'] = $request->file('image')->store('galleries', 'public');
        Gallery::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'galleries'])->with('success', 'Foto ditambahkan ke galeri!');
    }

    public function destroyGallery(Gallery $gallery)
    {
        $this->authorizeModule('galleries');
        if ($gallery->image) Storage::disk('public')->delete($gallery->image);
        $gallery->delete();
        return redirect()->route('admin.dashboard', ['tab' => 'galleries'])->with('success', 'Foto dihapus.');
    }

    // ==================== PESERTA DIDIK (MANUAL + IMPORT EXCEL/CSV) ====================
    public function storeStudent(Request $request)
    {
        $this->authorizeModule('students');
        $request->validate([
            'class_name' => 'required|string|max:50',
            'names_bulk' => 'required|string',
        ]);

        $students = json_decode(Setting::getVal('data_students', '[]'), true) ?: [];
        $lines = preg_split('/\r\n|\r|\n/', $request->names_bulk);
        $added = 0;

        foreach ($lines as $line) {
            $name = trim($line);
            if ($name !== '') {
                $students[] = [
                    'id'         => uniqid('std_'),
                    'nis'        => '',
                    'name'       => $name,
                    'gender'     => '',
                    'class_name' => trim($request->class_name),
                    'status'     => 'Aktif',
                ];
                $added++;
            }
        }

        Setting::setVal('data_students', json_encode($students));
        Setting::setVal('stat_students', (string) count($students));

        return redirect()->route('admin.dashboard', ['tab' => 'students'])
            ->with('success', "$added siswa berhasil ditambahkan ke kelas {$request->class_name}!");
    }

    private function parseXlsxRows(string $filePath): array
    {
        $rows = [];
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return $rows;
        }

        $sharedStrings = [];
        if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($ssXml);
            foreach ($xml->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                }
                $sharedStrings[] = $text;
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            return $rows;
        }

        $xml = simplexml_load_string($sheetXml);
        if (!isset($xml->sheetData->row)) {
            return $rows;
        }

        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                preg_match('/^([A-Z]+)/', $ref, $m);
                $colLetters = $m[1] ?? 'A';
                $colIdx = 0;
                for ($i = 0; $i < strlen($colLetters); $i++) {
                    $colIdx = $colIdx * 26 + (ord($colLetters[$i]) - ord('A') + 1);
                }
                $colIdx--;

                $type = (string) $cell['t'];
                $val = '';
                if ($type === 's') {
                    $val = $sharedStrings[(int) $cell->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowData[$colIdx] = trim($val);
            }
            if (!empty($rowData)) {
                $maxCol = max(array_keys($rowData));
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $rowData[$c] ?? '';
                }
                $rows[] = $normalized;
            }
        }
        return $rows;
    }

    public function importStudents(Request $request)
    {
        $this->authorizeModule('students');
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = [];

        if ($ext === 'xlsx') {
            $rows = $this->parseXlsxRows($file->getRealPath());
        } else {
            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                    $rows[] = array_map('trim', $data);
                }
                fclose($handle);
            }
        }

        if (count($rows) < 2) {
            return back()->withErrors(['File kosong atau tidak sesuai format Template Data Siswa.']);
        }

        // Petakan kolom berdasarkan header (no, Nama, NIS, L/P, Jenjang, Paralel, Status)
        $headers = array_map(fn($h) => strtolower(trim($h)), $rows[0]);
        $idxNama    = array_search('nama', $headers);
        $idxNis     = array_search('nis', $headers);
        $idxLp      = array_search('l/p', $headers);
        $idxJenjang = array_search('jenjang', $headers);
        $idxParalel = array_search('paralel', $headers);
        $idxStatus  = array_search('status', $headers);
        $idxKelas   = array_search('kelas', $headers);

        if ($idxNama === false) {
            return back()->withErrors(['Kolom "Nama" tidak ditemukan di baris pertama file Excel.']);
        }

        $students = json_decode(Setting::getVal('data_students', '[]'), true) ?: [];
        $added = 0;

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $nama = trim($r[$idxNama] ?? '');
            if ($nama === '') continue;

            // Gabungkan Jenjang + Paralel menjadi Kelas (cth: 10-1)
            $kelas = 'Lainnya';
            if ($idxKelas !== false && !empty($r[$idxKelas])) {
                $kelas = trim($r[$idxKelas]);
            } elseif ($idxJenjang !== false) {
                $jenjang = trim($r[$idxJenjang] ?? '');
                $paralel = $idxParalel !== false ? trim($r[$idxParalel] ?? '') : '';
                $kelas = $paralel !== '' ? "{$jenjang}-{$paralel}" : ($jenjang ?: 'Lainnya');
            }

            $students[] = [
                'id'         => uniqid('std_'),
                'nis'        => $idxNis !== false ? trim($r[$idxNis] ?? '') : '',
                'name'       => $nama,
                'gender'     => $idxLp !== false ? trim($r[$idxLp] ?? '') : '',
                'class_name' => $kelas,
                'status'     => $idxStatus !== false ? (trim($r[$idxStatus] ?? '') ?: 'Aktif') : 'Aktif',
            ];
            $added++;
        }

        Setting::setVal('data_students', json_encode($students));
        Setting::setVal('stat_students', (string) count($students));

        return redirect()->route('admin.dashboard', ['tab' => 'students'])
            ->with('success', "Berhasil mengimpor $added data siswa dari file Excel!");
    }

    public function destroyStudent(string $id)
    {
        $this->authorizeModule('students');
        $students = json_decode(Setting::getVal('data_students', '[]'), true) ?: [];
        $students = array_values(array_filter($students, fn($s) => ($s['id'] ?? '') !== $id));

        Setting::setVal('data_students', json_encode($students));
        Setting::setVal('stat_students', (string) count($students));

        return redirect()->route('admin.dashboard', ['tab' => 'students'])->with('success', 'Data siswa dihapus.');
    }

    public function destroyAllStudents()
    {
        $this->authorizeModule('students');
        Setting::setVal('data_students', '[]');
        Setting::setVal('stat_students', '0');

        return redirect()->route('admin.dashboard', ['tab' => 'students'])->with('success', 'Semua data siswa berhasil dikosongkan.');
    }

    // ==================== PPDB (PENDAFTARAN SISWA BARU) ====================
    public function updatePpdbSettings(Request $request)
    {
        $this->authorizeModule('ppdb');
        $request->validate([
            'ppdb_start' => 'required|date',
            'ppdb_end'   => 'required|date|after:ppdb_start',
            'ppdb_info'  => 'nullable|string|max:500',
        ]);

        Setting::setVal('ppdb_start', $request->ppdb_start);
        Setting::setVal('ppdb_end', $request->ppdb_end);
        Setting::setVal('ppdb_info', trim($request->ppdb_info ?? ''));

        return redirect()->route('admin.dashboard', ['tab' => 'ppdb'])
            ->with('success', 'Jadwal pendaftaran PPDB berhasil disimpan!');
    }

    public function storePpdbAdmin(Request $request)
    {
        $this->authorizeModule('ppdb');
        $data = $request->validate([
            'name'          => 'required|string|max:150',
            'nisn'          => 'nullable|string|max:30',
            'nik'           => 'nullable|string|max:30',
            'gender'        => 'required|in:L,P',
            'birth_place'   => 'required|string|max:100',
            'birth_date'    => 'required|date',
            'origin_school' => 'required|string|max:150',
            'address'       => 'required|string|max:300',
            'parent_name'   => 'required|string|max:150',
            'phone'         => 'required|string|max:30',
            'kk_file'       => 'nullable|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $kkPath = null;
        if ($request->hasFile('kk_file')) {
            $kkPath = $request->file('kk_file')->store('ppdb_kk', 'public');
        }

        $ppdbList = json_decode(Setting::getVal('data_ppdb', '[]'), true) ?: [];
        $ppdbList[] = [
            'id'            => uniqid('ppdb_'),
            'reg_no'        => 'PPDB-' . date('Y') . '-' . str_pad(count($ppdbList) + 1, 3, '0', STR_PAD_LEFT),
            'name'          => trim($data['name']),
            'nisn'          => trim($data['nisn'] ?? ''),
            'nik'           => trim($data['nik'] ?? ''),
            'gender'        => $data['gender'],
            'birth_place'   => trim($data['birth_place']),
            'birth_date'    => $data['birth_date'],
            'origin_school' => trim($data['origin_school']),
            'address'       => trim($data['address']),
            'parent_name'   => trim($data['parent_name']),
            'phone'         => trim($data['phone']),
            'kk_file'       => $kkPath,
            'created_at'    => now()->format('d-m-Y H:i'),
        ];

        Setting::setVal('data_ppdb', json_encode($ppdbList));

        return redirect()->route('admin.dashboard', ['tab' => 'ppdb'])
            ->with('success', 'Pendaftar baru (' . $data['name'] . ') berhasil ditambahkan oleh panitia!');
    }

    public function destroyPpdb(string $id)
    {
        $this->authorizeModule('ppdb');
        $ppdbList = json_decode(Setting::getVal('data_ppdb', '[]'), true) ?: [];
        foreach ($ppdbList as $item) {
            if (($item['id'] ?? '') === $id && !empty($item['kk_file'])) {
                Storage::disk('public')->delete($item['kk_file']);
            }
        }
        $ppdbList = array_values(array_filter($ppdbList, fn($p) => ($p['id'] ?? '') !== $id));
        Setting::setVal('data_ppdb', json_encode($ppdbList));

        return redirect()->route('admin.dashboard', ['tab' => 'ppdb'])->with('success', 'Data pendaftar dihapus.');
    }

    public function exportPpdb()
    {
        $this->authorizeModule('ppdb');
        $ppdbList = json_decode(Setting::getVal('data_ppdb', '[]'), true) ?: [];
        $filename = 'Data_PPDB_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($ppdbList) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca kolom dengan rapi
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['No Daftar', 'Nama Lengkap', 'NISN', 'NIK', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Asal Sekolah', 'Alamat', 'Nama Orang Tua/Wali', 'No HP/WA', 'Status KK', 'Waktu Daftar']);
            foreach ($ppdbList as $p) {
                fputcsv($out, [
                    $p['reg_no'] ?? '-',
                    $p['name'] ?? '-',
                    $p['nisn'] ?? '-',
                    $p['nik'] ?? '-',
                    $p['gender'] ?? '-',
                    $p['birth_place'] ?? '-',
                    $p['birth_date'] ?? '-',
                    $p['origin_school'] ?? '-',
                    $p['address'] ?? '-',
                    $p['parent_name'] ?? '-',
                    $p['phone'] ?? '-',
                    !empty($p['kk_file']) ? 'Sudah Upload' : 'Belum Upload',
                    $p['created_at'] ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ==================== GURU & TENDIK ====================
    public function storeTeacher(Request $request)
    {
        $this->authorizeModule('teachers');
        $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|string|max:50',
            'subject' => 'nullable|string|max:150',
            'homeroom_class' => 'nullable|string|max:50',
        ]);

        $teachers = json_decode(Setting::getVal('data_teachers', '[]'), true) ?: [];
        $teachers[] = [
            'id' => uniqid('tch_'),
            'name' => trim($request->name),
            'type' => $request->type,
            'subject' => trim($request->subject ?? ''),
            'homeroom_class' => trim($request->homeroom_class ?? ''),
        ];

        Setting::setVal('data_teachers', json_encode($teachers));
        Setting::setVal('stat_teachers', (string) count($teachers));

        return redirect()->route('admin.dashboard', ['tab' => 'teachers'])->with('success', 'Data Guru/Tendik ditambahkan!');
    }

    public function destroyTeacher(string $id)
    {
        $this->authorizeModule('teachers');
        $teachers = json_decode(Setting::getVal('data_teachers', '[]'), true) ?: [];
        $teachers = array_values(array_filter($teachers, fn($t) => ($t['id'] ?? '') !== $id));

        Setting::setVal('data_teachers', json_encode($teachers));
        Setting::setVal('stat_teachers', (string) count($teachers));

        return redirect()->route('admin.dashboard', ['tab' => 'teachers'])->with('success', 'Data Guru/Tendik dihapus.');
    }

    // ==================== SERTIFIKAT AKREDITASI ====================
    public function updateAccreditation(Request $request)
    {
        $this->authorizeModule('accreditation');
        $request->validate([
            'stat_accred' => 'required|string|max:20',
            'accreditation_desc' => 'nullable|string|max:255',
            'accreditation_file' => 'nullable|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        Setting::setVal('stat_accred', trim($request->stat_accred));
        Setting::setVal('accreditation_desc', trim($request->accreditation_desc ?? ''));

        if ($request->hasFile('accreditation_file')) {
            if ($old = Setting::getVal('accreditation_file')) Storage::disk('public')->delete($old);
            $path = $request->file('accreditation_file')->store('accreditation', 'public');
            Setting::setVal('accreditation_file', $path);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'accreditation'])
            ->with('success', 'Data & Sertifikat Akreditasi berhasil disimpan!');
    }

    // ==================== EKSTRAKURIKULER ====================
    public function storeExtracurricular(Request $request)
    {
        $this->authorizeModule('extracurriculars');
        $request->validate([
            'name' => 'required|string|max:100',
            'coach' => 'required|string|max:150',
            'schedule' => 'nullable|string|max:100',
        ]);

        $ekskul = json_decode(Setting::getVal('data_extracurriculars', '[]'), true) ?: [];
        $ekskul[] = [
            'id' => uniqid('eks_'),
            'name' => trim($request->name),
            'coach' => trim($request->coach),
            'schedule' => trim($request->schedule ?? ''),
        ];

        Setting::setVal('data_extracurriculars', json_encode($ekskul));
        Setting::setVal('stat_ekskul', (string) count($ekskul));

        return redirect()->route('admin.dashboard', ['tab' => 'extracurriculars'])->with('success', 'Ekstrakurikuler ditambahkan!');
    }

    public function destroyExtracurricular(string $id)
    {
        $this->authorizeModule('extracurriculars');
        $ekskul = json_decode(Setting::getVal('data_extracurriculars', '[]'), true) ?: [];
        $ekskul = array_values(array_filter($ekskul, fn($e) => ($e['id'] ?? '') !== $id));

        Setting::setVal('data_extracurriculars', json_encode($ekskul));
        Setting::setVal('stat_ekskul', (string) count($ekskul));

        return redirect()->route('admin.dashboard', ['tab' => 'extracurriculars'])->with('success', 'Ekstrakurikuler dihapus.');
    }

    // ==================== KELOLA STAF / BAWAHAN ADMIN ====================
    public function storeStaff(Request $request)
    {
        $this->authorizeModule('staff');
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'permissions' => 'required|array|min:1',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $allPerms = json_decode(Setting::getVal('staff_permissions', '{}'), true) ?: [];
        $allPerms[$user->id] = $request->permissions;
        Setting::setVal('staff_permissions', json_encode($allPerms));

        return redirect()->route('admin.dashboard', ['tab' => 'staff'])
            ->with('success', "Akun staf {$user->name} berhasil dibuat!");
    }

    public function destroyStaff(User $user)
    {
        $this->authorizeModule('staff');
        if ($user->id === 1) {
            return back()->withErrors(['Akun Super Admin utama tidak bisa dihapus.']);
        }

        $allPerms = json_decode(Setting::getVal('staff_permissions', '{}'), true) ?: [];
        unset($allPerms[$user->id]);
        Setting::setVal('staff_permissions', json_encode($allPerms));

        $user->delete();
        return redirect()->route('admin.dashboard', ['tab' => 'staff'])->with('success', 'Akun staf dihapus.');
    }

    // ==================== PENGUMUMAN KELULUSAN & SKL KELAS XII ====================
    public function updateGraduationSettings(Request $request)
    {
        $this->authorizeModule('graduation');
        $request->validate([
            'graduation_open_at' => 'required|date',
            'graduation_year'    => 'nullable|string|max:30',
            'graduation_message' => 'nullable|string|max:1000',
        ]);

        Setting::setVal('graduation_open_at', $request->graduation_open_at);
        Setting::setVal('graduation_year', trim($request->graduation_year ?? date('Y') . '/' . (date('Y') + 1)));
        Setting::setVal('graduation_message', trim($request->graduation_message ?? ''));

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])
            ->with('success', 'Pengaturan jadwal pengumuman kelulusan disimpan!');
    }

    public function storeGraduation(Request $request)
    {
        $this->authorizeModule('graduation');
        $data = $request->validate([
            'nisn'       => 'required|string|max:30',
            'name'       => 'required|string|max:150',
            'class_name' => 'required|string|max:50',
            'status'     => 'required|in:LULUS,DITUNDA',
            'skl_file'   => 'nullable|mimes:pdf|max:5120',
        ]);

        $sklPath = null;
        if ($request->hasFile('skl_file')) {
            $sklPath = $request->file('skl_file')->store('skl', 'public');
        }

        $list = json_decode(Setting::getVal('data_graduations', '[]'), true) ?: [];
        $list[] = [
            'id'         => uniqid('grad_'),
            'nisn'       => trim($data['nisn']),
            'name'       => trim($data['name']),
            'class_name' => trim($data['class_name']),
            'status'     => $data['status'],
            'skl_file'   => $sklPath,
        ];

        Setting::setVal('data_graduations', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])
            ->with('success', 'Data kelulusan ' . $data['name'] . ' berhasil ditambahkan!');
    }

    public function importGraduations(Request $request)
    {
        $this->authorizeModule('graduation');
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = [];

        if ($ext === 'xlsx') {
            $rows = $this->parseXlsxRows($file->getRealPath());
        } else {
            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                    $rows[] = array_map('trim', $data);
                }
                fclose($handle);
            }
        }

        if (count($rows) < 2) {
            return back()->withErrors(['File kosong atau tidak sesuai format.']);
        }

        $headers = array_map(fn($h) => strtolower(trim($h)), $rows[0]);
        $idxNisn   = array_search('nisn', $headers);
        $idxNama   = array_search('nama', $headers);
        $idxKelas  = array_search('kelas', $headers);
        $idxStatus = array_search('status', $headers);

        if ($idxNisn === false || $idxNama === false) {
            return back()->withErrors(['File wajib memiliki kolom "NISN" dan "Nama" di baris pertama.']);
        }

        $list = json_decode(Setting::getVal('data_graduations', '[]'), true) ?: [];
        $added = 0;

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $nisn = trim($r[$idxNisn] ?? '');
            $nama = trim($r[$idxNama] ?? '');
            if ($nisn === '' || $nama === '') continue;

            $rawStatus = strtoupper(trim($idxStatus !== false ? ($r[$idxStatus] ?? 'LULUS') : 'LULUS'));
            $status = str_contains($rawStatus, 'TUNDA') || str_contains($rawStatus, 'TIDAK') ? 'DITUNDA' : 'LULUS';

            $list[] = [
                'id'         => uniqid('grad_'),
                'nisn'       => $nisn,
                'name'       => $nama,
                'class_name' => $idxKelas !== false ? trim($r[$idxKelas] ?? 'XII') : 'XII',
                'status'     => $status,
                'skl_file'   => null,
            ];
            $added++;
        }

        Setting::setVal('data_graduations', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])
            ->with('success', "Berhasil mengimpor $added data kelulusan kelas XII!");
    }

    public function uploadSkl(Request $request, string $id)
    {
        $this->authorizeModule('graduation');
        $request->validate([
            'skl_file' => 'required|mimes:pdf|max:5120',
        ]);

        $list = json_decode(Setting::getVal('data_graduations', '[]'), true) ?: [];
        foreach ($list as &$item) {
            if (($item['id'] ?? '') === $id) {
                if (!empty($item['skl_file'])) {
                    Storage::disk('public')->delete($item['skl_file']);
                }
                $item['skl_file'] = $request->file('skl_file')->store('skl', 'public');
                break;
            }
        }
        unset($item);

        Setting::setVal('data_graduations', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])
            ->with('success', 'File SKL berhasil diunggah!');
    }

    public function uploadSklBulk(Request $request)
    {
        $this->authorizeModule('graduation');
        $request->validate([
            'skl_files'   => 'required|array|min:1',
            'skl_files.*' => 'mimes:pdf|max:5120',
        ]);

        $list = json_decode(Setting::getVal('data_graduations', '[]'), true) ?: [];
        $matched = 0;

        foreach ($request->file('skl_files') as $file) {
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $nisnFromFile = trim($baseName);

            foreach ($list as &$item) {
                if (trim($item['nisn'] ?? '') === $nisnFromFile) {
                    if (!empty($item['skl_file'])) {
                        Storage::disk('public')->delete($item['skl_file']);
                    }
                    $item['skl_file'] = $file->store('skl', 'public');
                    $matched++;
                    break;
                }
            }
            unset($item);
        }

        Setting::setVal('data_graduations', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])
            ->with('success', "Upload massal selesai! $matched file SKL otomatis cocok dengan NISN siswa.");
    }

    public function destroyGraduation(string $id)
    {
        $this->authorizeModule('graduation');
        $list = json_decode(Setting::getVal('data_graduations', '[]'), true) ?: [];
        foreach ($list as $item) {
            if (($item['id'] ?? '') === $id && !empty($item['skl_file'])) {
                Storage::disk('public')->delete($item['skl_file']);
            }
        }
        $list = array_values(array_filter($list, fn($g) => ($g['id'] ?? '') !== $id));
        Setting::setVal('data_graduations', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])->with('success', 'Data kelulusan dihapus.');
    }

    public function destroyAllGraduations()
    {
        $this->authorizeModule('graduation');
        $list = json_decode(Setting::getVal('data_graduations', '[]'), true) ?: [];
        foreach ($list as $item) {
            if (!empty($item['skl_file'])) {
                Storage::disk('public')->delete($item['skl_file']);
            }
        }
        Setting::setVal('data_graduations', '[]');

        return redirect()->route('admin.dashboard', ['tab' => 'graduation'])->with('success', 'Semua data kelulusan & file SKL dikosongkan.');
    }


        // ==================== SUDUT LITERASI (KARYA SISWA & STAF) ====================
    public function storeLiteracy(Request $request)
    {
        $this->authorizeModule('literacy');
        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'category'    => 'required|string|max:50',
            'author_name' => 'required|string|max:120',
            'author_role' => 'required|string|max:50',
            'content'     => 'required|string',
            'cover_image' => 'nullable|image|max:3072',
        ]);

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('literacy', 'public');
        }

        $list = json_decode(Setting::getVal('data_literacy', '[]'), true) ?: [];
        array_unshift($list, [
            'id'          => uniqid('lit_'),
            'slug'        => Str::slug($data['title']) . '-' . time(),
            'title'       => trim($data['title']),
            'category'    => $data['category'],
            'author_name' => trim($data['author_name']),
            'author_role' => $data['author_role'],
            'author_id'   => Auth::id(),
            'cover_image' => $coverPath,
            'content'     => trim($data['content']),
            'created_at'  => now()->format('d M Y'),
        ]);

        Setting::setVal('data_literacy', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'literacy'])
            ->with('success', 'Karya literasi berhasil dipublikasikan!');
    }

    public function destroyLiteracy(string $id)
    {
        $this->authorizeModule('literacy');
        $list = json_decode(Setting::getVal('data_literacy', '[]'), true) ?: [];

        foreach ($list as $item) {
            if (($item['id'] ?? '') === $id) {
                if (!$this->isSuperAdmin() && ($item['author_id'] ?? null) !== Auth::id()) {
                    abort(403, 'Anda hanya dapat menghapus karya yang Anda tulis sendiri.');
                }
                if (!empty($item['cover_image'])) {
                    Storage::disk('public')->delete($item['cover_image']);
                }
                break;
            }
        }

        $list = array_values(array_filter($list, fn($l) => ($l['id'] ?? '') !== $id));
        Setting::setVal('data_literacy', json_encode($list));

        return redirect()->route('admin.dashboard', ['tab' => 'literacy'])
            ->with('success', 'Karya literasi dihapus.');
    }



}
