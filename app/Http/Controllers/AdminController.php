<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\PortalApp;
use App\Models\Post;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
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
        $tab = $request->get('tab', 'settings');
        $settings = Setting::pluck('value', 'key')->toArray();
        $apps = PortalApp::orderBy('order')->get();
        $posts = Post::latest()->get();
        $galleries = Gallery::latest()->get();

        return view('admin.dashboard', compact('tab', 'settings', 'apps', 'posts', 'galleries'));
    }

    public function updateSettings(Request $request)
    {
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

        // Upload Logo Madrasah
        if ($request->hasFile('school_logo')) {
            $oldLogo = Setting::getVal('school_logo');
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
            $path = $request->file('school_logo')->store('settings', 'public');
            Setting::setVal('school_logo', $path);
        }

        // Upload Background Hero
        if ($request->hasFile('hero_bg')) {
            $oldBg = Setting::getVal('hero_bg');
            if ($oldBg) {
                Storage::disk('public')->delete($oldBg);
            }
            $path = $request->file('hero_bg')->store('settings', 'public');
            Setting::setVal('hero_bg', $path);
        }

        // Upload Foto Kepala Madrasah
        if ($request->hasFile('headmaster_photo')) {
            $oldPhoto = Setting::getVal('headmaster_photo');
            if ($oldPhoto) {
                Storage::disk('public')->delete($oldPhoto);
            }
            $path = $request->file('headmaster_photo')->store('settings', 'public');
            Setting::setVal('headmaster_photo', $path);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'settings'])
            ->with('success', 'Pengaturan website, logo, background & profil Kepala Madrasah berhasil disimpan!');
    }

    public function storeApp(Request $request)
    {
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

        return redirect()->route('admin.dashboard', ['tab' => 'apps'])
            ->with('success', 'Aplikasi baru berhasil ditambahkan ke portal!');
    }

    public function updateApp(Request $request, PortalApp $app)
    {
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

        return redirect()->route('admin.dashboard', ['tab' => 'apps'])
            ->with('success', 'Data aplikasi berhasil diperbarui!');
    }

    public function destroyApp(PortalApp $app)
    {
        $app->delete();
        return redirect()->route('admin.dashboard', ['tab' => 'apps'])
            ->with('success', 'Aplikasi berhasil dihapus.');
    }

    public function storePost(Request $request)
    {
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

        return redirect()->route('admin.dashboard', ['tab' => 'posts'])
            ->with('success', 'Berita berhasil dipublikasikan!');
    }

    public function destroyPost(Post $post)
    {
        if ($post->image) {
            Storage::disk('public')->delete($post->image);
        }
        $post->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'posts'])
            ->with('success', 'Berita berhasil dihapus.');
    }

    public function storeGallery(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'category' => 'required|string|max:50',
            'image' => 'required|image|max:4096',
        ]);

        $data['image'] = $request->file('image')->store('galleries', 'public');
        Gallery::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'galleries'])
            ->with('success', 'Foto berhasil ditambahkan ke galeri!');
    }

    public function destroyGallery(Gallery $gallery)
    {
        if ($gallery->image) {
            Storage::disk('public')->delete($gallery->image);
        }
        $gallery->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'galleries'])
            ->with('success', 'Foto galeri berhasil dihapus.');
    }
}