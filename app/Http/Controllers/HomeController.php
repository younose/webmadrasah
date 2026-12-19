<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\PortalApp;
use App\Models\Post;
use App\Models\Gallery;

class HomeController extends Controller
{
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $apps = PortalApp::where('is_active', true)->orderBy('order')->get();
        $posts = Post::where('is_published', true)->latest()->take(6)->get();
        $galleries = Gallery::latest()->get();

        // Data Fase 2 (diambil dari settings JSON)
        $students = json_decode($settings['data_students'] ?? '[]', true) ?: [];
        $teachers = json_decode($settings['data_teachers'] ?? '[]', true) ?: [];
        $extracurriculars = json_decode($settings['data_extracurriculars'] ?? '[]', true) ?: [];

        // Kelompokkan siswa berdasarkan kelas & urutkan nama kelasnya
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

}
