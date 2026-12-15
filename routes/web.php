<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AdminController;

// Halaman Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/berita/{slug}', [HomeController::class, 'showPost'])->name('post.show');

// Autentikasi Admin
Route::get('/login', [AdminController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:5,1')->name('login.post'); // maks 5 percobaan per menit
Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

// Panel Admin (Wajib Login)
Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');

    Route::post('/apps', [AdminController::class, 'storeApp'])->name('apps.store');
    Route::put('/apps/{app}', [AdminController::class, 'updateApp'])->name('apps.update');
    Route::delete('/apps/{app}', [AdminController::class, 'destroyApp'])->name('apps.destroy');

    Route::post('/posts', [AdminController::class, 'storePost'])->name('posts.store');
    Route::delete('/posts/{post}', [AdminController::class, 'destroyPost'])->name('posts.destroy');

    Route::post('/galleries', [AdminController::class, 'storeGallery'])->name('galleries.store');
    Route::delete('/galleries/{gallery}', [AdminController::class, 'destroyGallery'])->name('galleries.destroy');
});