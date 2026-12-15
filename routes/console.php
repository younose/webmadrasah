<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Buat / ganti akun admin: php artisan admin:akun
Artisan::command('admin:akun', function () {
    $user = User::oldest('id')->first();

    $email = trim((string) $this->ask('Email admin', $user?->email));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Format email tidak valid.');

        return 1;
    }

    $password = (string) $this->secret('Password baru (minimal 12 karakter, tidak tampil saat diketik)');
    if (mb_strlen($password) < 12) {
        $this->error('Password minimal 12 karakter.');

        return 1;
    }
    if ($password !== (string) $this->secret('Ulangi password baru')) {
        $this->error('Password tidak sama.');

        return 1;
    }

    $user ??= new User(['name' => 'Administrator Madrasah']);
    $user->fill(['email' => $email, 'password' => $password]);
    $user->setRememberToken(Str::random(60));
    $user->save();

    // Keluarkan semua sesi login lama
    if (config('session.driver') === 'database') {
        DB::table(config('session.table'))->where('user_id', $user->id)->delete();
    }

    $this->info("Akun admin tersimpan: {$user->email}");

    return 0;
})->purpose('Ganti email dan password admin website');
