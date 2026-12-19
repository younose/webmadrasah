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
    // Helper: Cek apakah user yang login adalah Super Admin (akun pertama / id 1)
    private function isSuperAdmin(): bool
    {
        return Auth::check() && Auth::id() === 1;
    }

    // Helper: Ambil daftar hak akses user
    private function getUserPermissions(?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();
        if ($userId === 1) {
            return ['settings', 'apps', 'posts', 'galleries', 'students', 'teachers', 'accreditation', 'extracurriculars', 'staff'];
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

        // Default tab diarahkan ke menu pertama yang boleh diakses user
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

        $staffUsers = $isSuperAdmin ? User::where('id', '!=', 1)->get() : collect();
        $allStaffPerms = json_decode($settings['staff_permissions'] ?? '{}', true) ?: [];

        return view('admin.dashboard', compact(
            'tab', 'permissions', 'isSuperAdmin', 'settings', 'apps', 'posts', 'galleries',
            'students', 'teachers', 'extracurriculars', 'staffUsers', 'allStaffPerms'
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

    // ==================== PESERTA DIDIK (SISWA PER KELAS) ====================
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
                    'id' => uniqid('std_'),
                    'class_name' => trim($request->class_name),
                    'name' => $name,
                ];
                $added++;
            }
        }

        Setting::setVal('data_students', json_encode($students));
        Setting::setVal('stat_students', (string) count($students));

        return redirect()->route('admin.dashboard', ['tab' => 'students'])
            ->with('success', "$added siswa berhasil ditambahkan ke kelas {$request->class_name}!");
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

    // ==================== SERTIFIKAT AKREDITASI (PDF / JPG / PNG) ====================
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
}
