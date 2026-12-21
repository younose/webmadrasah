<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\PortalApp;
use App\Models\Post;
use App\Models\Gallery;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $apps = PortalApp::where('is_active', true)->orderBy('order')->get();
        $posts = Post::where('is_published', true)->latest()->take(6)->get();
        $galleries = Gallery::latest()->get();

        $students = json_decode($settings['data_students'] ?? '[]', true) ?: [];
        $teachers = json_decode($settings['data_teachers'] ?? '[]', true) ?: [];
        $extracurriculars = json_decode($settings['data_extracurriculars'] ?? '[]', true) ?: [];

        $studentsByClass = [];
        foreach ($students as $s) {
            $kelas = $s['class_name'] ?? 'Lainnya';
            $studentsByClass[$kelas][] = $s;
        }
        ksort($studentsByClass);

        return view('home', compact(
            'settings', 'apps', 'posts', 'galleries',
            'students', 'studentsByClass', 'teachers', 'extracurriculars'
        ));
    }

    public function showPost($slug)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $post = Post::where('slug', $slug)->firstOrFail();
        $recentPosts = Post::where('is_published', true)
            ->where('id', '!=', $post->id)
            ->latest()
            ->take(5)
            ->get();

        return view('post-detail', compact('settings', 'post', 'recentPosts'));
    }

    private function isPpdbOpen(array $settings): bool
    {
        $start = $settings['ppdb_start'] ?? null;
        $end = $settings['ppdb_end'] ?? null;
        if (!$start || !$end) {
            return false;
        }
        $now = now();
        return $now->between(\Carbon\Carbon::parse($start), \Carbon\Carbon::parse($end));
    }

    public function showPpdb()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $isOpen = $this->isPpdbOpen($settings);

        return view('ppdb', compact('settings', 'isOpen'));
    }

    public function storePpdb(Request $request)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        if (!$this->isPpdbOpen($settings)) {
            return back()->withErrors(['Pendaftaran saat ini sedang ditutup.']);
        }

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

        return redirect()->route('ppdb.show')
            ->with('success', 'Alhamdulillah! Pendaftaran atas nama ' . $data['name'] . ' berhasil tersimpan.');
    }


        // ==================== PENGUMUMAN KELULUSAN & SKL ====================
    private function isGraduationOpen(array $settings): bool
    {
        $openAt = $settings['graduation_open_at'] ?? null;
        if (!$openAt) {
            return false;
        }
        return now()->greaterThanOrEqualTo(\Carbon\Carbon::parse($openAt));
    }

    public function showGraduation()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $isOpen = $this->isGraduationOpen($settings);
        $openAt = $settings['graduation_open_at'] ?? null;
        $result = session('graduation_result');

        return view('kelulusan', compact('settings', 'isOpen', 'openAt', 'result'));
    }

    public function checkGraduation(Request $request)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        if (!$this->isGraduationOpen($settings)) {
            return back()->withErrors(['Pengumuman kelulusan belum dibuka.']);
        }

        $request->validate([
            'nisn' => 'required|string|max:30',
        ]);

        $nisn = trim($request->nisn);
        $list = json_decode($settings['data_graduations'] ?? '[]', true) ?: [];
        $found = null;

        foreach ($list as $item) {
            if (trim($item['nisn'] ?? '') === $nisn) {
                $found = $item;
                break;
            }
        }

        if (!$found) {
            return back()->withErrors(["NISN ($nisn) tidak ditemukan dalam data kelulusan kelas XII."])->withInput();
        }

        return redirect()->route('graduation.show')->with('graduation_result', $found);
    }

    public function downloadSkl(string $nisn)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        if (!$this->isGraduationOpen($settings)) {
            abort(403, 'Pengumuman kelulusan belum dibuka.');
        }

        $list = json_decode($settings['data_graduations'] ?? '[]', true) ?: [];
        $found = null;
        foreach ($list as $item) {
            if (trim($item['nisn'] ?? '') === trim($nisn)) {
                $found = $item;
                break;
            }
        }

        if (!$found || empty($found['skl_file'])) {
            abort(404, 'File SKL belum tersedia.');
        }

        $path = storage_path('app/public/' . $found['skl_file']);
        if (!file_exists($path)) {
            abort(404, 'File SKL tidak ditemukan di server.');
        }

        $safeName = 'SKL_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $found['name'] ?? $nisn) . '.pdf';
        return response()->download($path, $safeName);
    }


        // ==================== SUDUT LITERASI ====================
    public function showLiteracy(Request $request)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $allItems = json_decode($settings['data_literacy'] ?? '[]', true) ?: [];

        $category = $request->get('kategori', 'Semua');
        $search = trim($request->get('q', ''));

        $literacies = array_values(array_filter($allItems, function ($item) use ($category, $search) {
            $matchCat = ($category === 'Semua' || ($item['category'] ?? '') === $category);
            $matchSearch = ($search === '' ||
                stripos($item['title'] ?? '', $search) !== false ||
                stripos($item['author_name'] ?? '', $search) !== false);
            return $matchCat && $matchSearch;
        }));

        return view('literasi', compact('settings', 'literacies', 'category', 'search'));
    }

    public function showLiteracyDetail(string $slug)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $allItems = json_decode($settings['data_literacy'] ?? '[]', true) ?: [];

        $item = null;
        foreach ($allItems as $lit) {
            if (($lit['slug'] ?? '') === $slug) {
                $item = $lit;
                break;
            }
        }

        if (!$item) {
            abort(404, 'Karya literasi tidak ditemukan.');
        }

        $recent = array_slice(array_values(array_filter($allItems, fn($x) => ($x['slug'] ?? '') !== $slug)), 0, 5);

        return view('literasi-detail', compact('settings', 'item', 'recent'));
    }


}

