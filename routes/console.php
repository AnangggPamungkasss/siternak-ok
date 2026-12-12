<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('gatewa:webhook-url', function () {
    $token = config('services.whatsapp.webhook_token');
    if (! $token) {
        $this->error('Isi GATEWA_WEBHOOK_TOKEN di .env terlebih dahulu.');

        return 1;
    }

    $this->line(route('gatewa.webhook', ['token' => $token]));
})->purpose('Tampilkan URL rahasia untuk webhook perangkat Gatewa');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ternak:reset-password {email}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (!$user) {
        $this->error('Akun tidak ditemukan.');
        return 1;
    }

    $password = $this->secret('Kata sandi baru (minimal 12 karakter)');
    if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Kata sandi harus memiliki minimal 12 karakter dan maksimal 72 byte.');
        return 1;
    }

    if ($password !== $this->secret('Ulangi kata sandi baru')) {
        $this->error('Konfirmasi kata sandi tidak cocok.');
        return 1;
    }

    $user->forceFill([
        'password' => Hash::make($password),
        'remember_token' => Str::random(60),
        'login_expires_at' => now(),
    ])->save();

    if (config('session.driver') === 'database') {
        DB::connection(config('session.connection'))->table(config('session.table'))
            ->where('user_id', $user->getKey())->delete();
    }

    $this->info('Kata sandi sudah diperbarui.');
    return 0;
})->purpose('Mengganti kata sandi akun melalui terminal');

// Cronjob utama: Pembatasan waktu login operator maksimal 8 jam & sinkronisasi notifikasi peramban ponsel lapangan
Schedule::command('ternak:operator-session-cron')->everyMinute();
Schedule::command('ternak:send-whatsapp')->timezone('Asia/Makassar')->dailyAt('08:00')->withoutOverlapping();

// Cronjob siklus kebuntingan sapi setiap 8 jam (selaras dengan shift 8 jam operator lapangan) & tengah malam
Schedule::command('ternak:update-pregnancy-status')->cron('0 */8 * * *')->withoutOverlapping();
