<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/berita/{slug}', [HomeController::class, 'showPost'])->name('post.show');

// PPDB Publik (Pendaftaran Siswa Baru)
Route::get('/ppdb', [HomeController::class, 'showPpdb'])->name('ppdb.show');
Route::post('/ppdb', [HomeController::class, 'storePpdb'])->name('ppdb.store');

// Autentikasi Admin & Staf
Route::get('/login', [AdminController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

// Panel Admin & Staf (Wajib Login)
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', fn() => redirect()->route('admin.dashboard'));

    // Profil & Tema
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');

    // Portal Aplikasi
    Route::post('/apps', [AdminController::class, 'storeApp'])->name('apps.store');
    Route::put('/apps/{app}', [AdminController::class, 'updateApp'])->name('apps.update');
    Route::delete('/apps/{app}', [AdminController::class, 'destroyApp'])->name('apps.destroy');

    // Berita
    Route::post('/posts', [AdminController::class, 'storePost'])->name('posts.store');
    Route::delete('/posts/{post}', [AdminController::class, 'destroyPost'])->name('posts.destroy');

    // Galeri
    Route::post('/galleries', [AdminController::class, 'storeGallery'])->name('galleries.store');
    Route::delete('/galleries/{gallery}', [AdminController::class, 'destroyGallery'])->name('galleries.destroy');

    // Peserta Didik (Per Kelas + Import Excel/CSV)
    Route::post('/students', [AdminController::class, 'storeStudent'])->name('students.store');
    Route::post('/students/import', [AdminController::class, 'importStudents'])->name('students.import');
    Route::delete('/students-all', [AdminController::class, 'destroyAllStudents'])->name('students.destroyAll');
    Route::delete('/students/{id}', [AdminController::class, 'destroyStudent'])->name('students.destroy');

    // PPDB (Pendaftaran Siswa Baru)
    Route::post('/ppdb/settings', [AdminController::class, 'updatePpdbSettings'])->name('ppdb.settings');
    Route::post('/ppdb/store', [AdminController::class, 'storePpdbAdmin'])->name('ppdb.store');
    Route::get('/ppdb/export', [AdminController::class, 'exportPpdb'])->name('ppdb.export');
    Route::delete('/ppdb/{id}', [AdminController::class, 'destroyPpdb'])->name('ppdb.destroy');

    // Guru & Tendik
    Route::post('/teachers', [AdminController::class, 'storeTeacher'])->name('teachers.store');
    Route::delete('/teachers/{id}', [AdminController::class, 'destroyTeacher'])->name('teachers.destroy');

    // Sertifikat Akreditasi
    Route::post('/accreditation', [AdminController::class, 'updateAccreditation'])->name('accreditation.update');

    // Ekstrakurikuler
    Route::post('/extracurriculars', [AdminController::class, 'storeExtracurricular'])->name('extracurriculars.store');
    Route::delete('/extracurriculars/{id}', [AdminController::class, 'destroyExtracurricular'])->name('extracurriculars.destroy');

    // Kelola Akun Staf / Bawahan (Khusus Super Admin)
    Route::post('/staff', [AdminController::class, 'storeStaff'])->name('staff.store');
    Route::delete('/staff/{user}', [AdminController::class, 'destroyStaff'])->name('staff.destroy');
});
