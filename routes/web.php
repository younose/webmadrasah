<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\EmaEmuController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/berita/{slug}', [HomeController::class, 'showPost'])->name('post.show');

// PPDB Publik (Pendaftaran Siswa Baru)
Route::get('/ppdb', [HomeController::class, 'showPpdb'])->name('ppdb.show');
Route::post('/ppdb', [HomeController::class, 'storePpdb'])->name('ppdb.store');

// Pengumuman Kelulusan & Download SKL (Kelas XII)
Route::get('/kelulusan', [HomeController::class, 'showGraduation'])->name('graduation.show');
Route::post('/kelulusan/cek', [HomeController::class, 'checkGraduation'])->name('graduation.check');
Route::get('/kelulusan/skl/{nisn}', [HomeController::class, 'downloadSkl'])->name('graduation.skl');

// Sudut Literasi Publik
Route::get('/literasi', [HomeController::class, 'showLiteracy'])->name('literacy.index');
Route::get('/literasi/{slug}', [HomeController::class, 'showLiteracyDetail'])->name('literacy.show');

// Maskot AI Madrasah (EMA & EMU)
Route::get('/ema-emu', [EmaEmuController::class, 'index'])->name('ema-emu.index');
Route::post('/ema-emu/ask', [EmaEmuController::class, 'ask'])->name('ema-emu.ask');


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

        // Agenda & Pengumuman (EMA & EMU)
    Route::get('/agenda', [EmaEmuController::class, 'agendaIndex'])->name('agenda.index');
    Route::post('/agenda', [EmaEmuController::class, 'agendaStore'])->name('agenda.store');
    Route::delete('/agenda/{id}', [EmaEmuController::class, 'agendaDelete'])->name('agenda.delete');


    // Portal Aplikasi
    Route::post('/apps', [AdminController::class, 'storeApp'])->name('apps.store');
    Route::put('/apps/{app}', [AdminController::class, 'updateApp'])->name('apps.update');
    Route::delete('/apps/{app}', [AdminController::class, 'destroyApp'])->name('apps.destroy');

    // Berita
    Route::post('/posts', [AdminController::class, 'storePost'])->name('posts.store');
    Route::delete('/posts/{post}', [AdminController::class, 'destroyPost'])->name('posts.destroy');

        // Sudut Literasi (Karya Siswa & Staf)
    Route::post('/literacy', [AdminController::class, 'storeLiteracy'])->name('literacy.store');
    Route::delete('/literacy/{id}', [AdminController::class, 'destroyLiteracy'])->name('literacy.destroy');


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

    // Pengumuman Kelulusan & SKL Kelas XII
    Route::post('/graduation/settings', [AdminController::class, 'updateGraduationSettings'])->name('graduation.settings');
    Route::post('/graduation/store', [AdminController::class, 'storeGraduation'])->name('graduation.store');
    Route::post('/graduation/import', [AdminController::class, 'importGraduations'])->name('graduation.import');
    Route::post('/graduation/skl-bulk', [AdminController::class, 'uploadSklBulk'])->name('graduation.sklBulk');
    Route::post('/graduation/{id}/skl', [AdminController::class, 'uploadSkl'])->name('graduation.skl');
    Route::delete('/graduation-all', [AdminController::class, 'destroyAllGraduations'])->name('graduation.destroyAll');
    Route::delete('/graduation/{id}', [AdminController::class, 'destroyGraduation'])->name('graduation.destroy');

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
