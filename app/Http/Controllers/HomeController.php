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

        return view('home', compact('settings', 'apps', 'posts', 'galleries'));
    }

    public function showPost($slug)
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $post = Post::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $recentPosts = Post::where('is_published', true)
            ->where('id', '!=', $post->id)
            ->latest()
            ->take(4)
            ->get();

        return view('post-detail', compact('settings', 'post', 'recentPosts'));
    }
}