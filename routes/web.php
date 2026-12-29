<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CowController;
use App\Http\Controllers\PregnancyController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CalfController;
use App\Http\Controllers\BullStrawController;
use App\Http\Controllers\StrawProposalController;
use App\Http\Controllers\NonIbInventoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\LandingPageSettingController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\MeetingController;

/*
|--------------------------------------------------------------------------
| Web Routes - SiTernak-OK (Sistem Pemantauan Kebuntingan Sapi Disnakbun Gorontalo)
|--------------------------------------------------------------------------
*/

// Public Home Landing Page & Authentication Routes
Route::get('/', [AuthController::class, 'showHome'])->name('home');
Route::post('/cek-sapi', [AuthController::class, 'showHome'])->middleware('throttle:10,1')->name('cows.public-status');
Route::get('/kehadiran', [AttendanceController::class, 'create'])->name('kehadiran.create');
Route::post('/kehadiran', [AttendanceController::class, 'store'])->middleware('throttle:60,1')->name('kehadiran.store');
Route::get('/kehadiran/rekap', [AttendanceController::class, 'index'])
    ->middleware(['auth', 'role:admin_provinsi'])->name('kehadiran.index');
Route::middleware(['auth', 'role:admin_provinsi'])->group(function () {
    Route::get('/rapat', [MeetingController::class, 'index'])->name('rapat.index');
    Route::post('/rapat', [MeetingController::class, 'save'])->name('rapat.store');
    Route::put('/rapat/{id}', [MeetingController::class, 'save'])->whereNumber('id')->name('rapat.update');
});
Route::get('/landing/banner/{filename}', [LandingPageSettingController::class, 'banner'])
    ->where('filename', '[A-Za-z0-9]+\.(?:jpe?g|png|webp)')->name('landing.banner');
Route::get('/guest-access', [AuthController::class, 'guestAccess'])->name('guest.access');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/guest-login', [AuthController::class, 'guestLogin'])->name('guest.login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Pengaturan akun pribadi tersedia untuk semua user yang sudah masuk.
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/whatsapp', [AccountController::class, 'updateWhatsapp'])->name('account.whatsapp.update');
});

// Public Read-Only Access Routes
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(\Inertia\Middleware::class)->name('dashboard');

// Data Sapi Betina (Akseptor IB)
Route::get('/cows', [CowController::class, 'index'])->name('cows.index');
Route::get('/cows/{id}', [CowController::class, 'show'])->name('cows.show');

// Menu Khusus: Data Kebuntingan Aktif & Ekspor Excel / PDF
Route::get('/pregnancies', [PregnancyController::class, 'index'])->name('pregnancies.index');
Route::get('/pregnancies/excel', [PregnancyController::class, 'exportExcel'])->name('pregnancies.excel');
Route::get('/pregnancies/pdf', [PregnancyController::class, 'exportPdf'])->name('pregnancies.pdf');

// Menu Terpadu: Data Pedet & Kelahiran
Route::get('/calves', [CalfController::class, 'index'])->name('calves.index');
Route::get('/calves/excel', [ReportController::class, 'exportCalvesExcel'])->name('calves.excel');
Route::get('/calves/pdf', [ReportController::class, 'exportCalvesPdf'])->name('calves.pdf');
Route::get('/calves/{id}', [CalfController::class, 'show'])->name('calves.show');

// Rekapitulasi Laporan & Ekspor Excel (.xlsx) / PDF
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
Route::get('/reports/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');

// Leaderboard & Evaluasi Kinerja Inseminator (+ Ekspor Excel & PDF)
Route::get('/inseminators', [ReportController::class, 'inseminators'])->name('reports.inseminators');
Route::get('/inseminators/pdf', [ReportController::class, 'exportInseminatorsPdf'])->name('reports.inseminators.pdf');
Route::get('/inseminators/excel', [ReportController::class, 'exportInseminatorsExcel'])->name('reports.inseminators.excel');

// Data Peternak (Pemilik Sapi)
Route::get('/farmers', [FarmerController::class, 'index'])->name('farmers.index');

// Inseminator & Admin Actions (Admin Kab/Kota dapat input susulan/backdate, Inseminator input bebas wilayah)
Route::middleware(['auth', 'role:admin_provinsi|admin_kabupaten_kota|inseminator'])->group(function () {
    // Halaman konfirmasi hanya untuk petugas, bukan akses publik read-only.
    Route::get('/confirmations', [NotificationController::class, 'index'])->name('confirmations.index');

    Route::get('/farmers/search-json', [FarmerController::class, 'searchJson'])->name('farmers.search-json');
    Route::get('/farmers/search-ib', [FarmerController::class, 'searchForInsemination'])->name('farmers.search-ib');
    Route::get('/cows-create', [CowController::class, 'create'])->name('cows.create');
    Route::post('/cows', [CowController::class, 'store'])->name('cows.store');
    Route::post('/pregnancy', [PregnancyController::class, 'store'])->name('pregnancy.store');

    Route::get('/cows-auto-nik', [CowController::class, 'getAutoNik'])->name('cows.auto-nik');
    Route::get('/cows/{id}/edit', [CowController::class, 'edit'])->name('cows.edit');
    Route::put('/cows/{id}', [CowController::class, 'update'])->name('cows.update');
    Route::post('/cows/{id}/deactivate', [CowController::class, 'deactivate'])->name('cows.deactivate');

    // Database Master Identitas Pejantan (Straw) — Lihat untuk semua petugas, kelola untuk Admin Provinsi
    Route::get('/straws/distribusi', [BullStrawController::class, 'distribution'])->name('straws.distribution');
    Route::post('/straws/distribusi/{balance}/rusak', [BullStrawController::class, 'damage'])
        ->middleware('role:inseminator')->name('straws.damage');
    Route::get('/straws/distribusi/{movement}/foto', [BullStrawController::class, 'damagePhoto'])
        ->name('straws.damage-photo');
    Route::get('/straws', [BullStrawController::class, 'index'])->name('straws.index');
    Route::get('/straws/details', [BullStrawController::class, 'details'])->name('straws.details');

    // Konfirmasi Kebuntingan 3 Tahap & Trigger Cron
    Route::put('/pregnancy/{id}/update-status', [PregnancyController::class, 'updateStatus'])->name('pregnancy.update-status');
    Route::post('/pregnancy/trigger-cron', [PregnancyController::class, 'triggerCron'])->name('pregnancy.trigger-cron');

    // Endpoint Notifikasi Peramban Ponsel & Pemantauan Sesi 8 Jam Inseminator
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/stage/{deliveryId}/ack', [NotificationController::class, 'acknowledgeStageNotification'])->name('notifications.stage.ack');
    Route::post('/notifications/sync-cron', [NotificationController::class, 'syncCron'])->name('notifications.sync-cron');

    // Edit, Update & Promosikan Pedet Betina
    Route::get('/calves/{id}/edit', [CalfController::class, 'edit'])->name('calves.edit');
    Route::put('/calves/{id}', [CalfController::class, 'update'])->name('calves.update');
    Route::post('/calves/{id}/promote', [CalfController::class, 'promoteToCow'])->name('calves.promote');
});

Route::middleware(['auth', 'role:admin_provinsi|admin_kabupaten_kota|kabid|kepala_dinas'])->group(function () {
    Route::get('/straws/distribusi/usulan', [StrawProposalController::class, 'index'])->name('straws.proposals');
    Route::post('/straws/distribusi/usulan', [StrawProposalController::class, 'store'])->name('straws.proposals.store');
    Route::post('/straws/distribusi/usulan/{proposal}/cancel', [StrawProposalController::class, 'cancel'])
        ->whereNumber('proposal')->name('straws.proposals.cancel');
    Route::post('/straws/distribusi/usulan/{proposal}', [StrawProposalController::class, 'process'])->whereNumber('proposal')->name('straws.proposals.process');
});
Route::middleware(['auth', 'role:admin_provinsi|admin_kabupaten_kota|inseminator'])->prefix('/stok-non-ib')->name('straws.non-ib.')->group(function () {
    Route::get('/', [NonIbInventoryController::class, 'index'])->name('index');
    Route::post('/barang', [NonIbInventoryController::class, 'storeItem'])->name('items.store');
    Route::put('/barang/{item}', [NonIbInventoryController::class, 'updateItem'])->whereNumber('item')->name('items.update');
    Route::post('/barang/{item}/stok', [NonIbInventoryController::class, 'restock'])->whereNumber('item')->name('items.restock');
    Route::post('/distribusi', [NonIbInventoryController::class, 'transferToInseminator'])->name('transfer');
    Route::post('/pemakaian', [NonIbInventoryController::class, 'recordUsage'])->name('usage');
});

// Administrasi Only Routes (Admin Provinsi & Admin Kabupaten/Kota)
Route::middleware(['auth', 'role:admin_provinsi|admin_kabupaten_kota'])->group(function () {
    Route::get('/pengaturan/landing-page', [LandingPageSettingController::class, 'edit'])->name('settings.landing.edit');
    Route::put('/pengaturan/landing-page', [LandingPageSettingController::class, 'update'])->name('settings.landing.update');

    Route::delete('/cows/{id}', [CowController::class, 'destroy'])->name('cows.destroy');
    Route::delete('/calves/{id}', [CalfController::class, 'destroy'])->name('calves.destroy');

    // Manajemen Peternak (NIK opsional)
    Route::middleware('permission:manage-farmers')->group(function () {
        Route::post('/farmers', [FarmerController::class, 'store'])->name('farmers.store');
        Route::put('/farmers/{id}', [FarmerController::class, 'update'])->name('farmers.update');
        Route::patch('/farmers/{id}/status', [FarmerController::class, 'toggleStatus'])->name('farmers.toggle-status');
    });
        Route::post('/straws/distribusi/inseminator', [BullStrawController::class, 'transferToInseminator'])
            ->name('straws.distribution.inseminator');

});

// Pengelolaan master straw dan wilayah hanya untuk Admin Provinsi.
Route::middleware(['auth', 'role:admin_provinsi', 'permission:manage-straws'])->group(function () {

    Route::get('/straws/audit/{audit}/photo', [BullStrawController::class, 'photo'])->name('straws.photo');
    Route::get('/straws/audit', [BullStrawController::class, 'audits'])->name('straws.audits');
    Route::post('/straws', [BullStrawController::class, 'store'])->name('straws.store');
    Route::patch('/straws/{straw}/stock', [BullStrawController::class, 'restock'])->name('straws.restock');
    Route::put('/straws/{id}', [BullStrawController::class, 'update'])->name('straws.update');
    Route::delete('/straws/{id}', [BullStrawController::class, 'destroy'])->name('straws.destroy');
});

Route::middleware(['auth', 'role:admin_provinsi', 'permission:manage-regions'])->group(function () {
    // Manajemen Wilayah Administratif (Provinsi)
    Route::get('/regions', [RegionController::class, 'index'])->name('regions.index');
    Route::post('/regions/regency', [RegionController::class, 'storeRegency'])->name('regions.store-regency');
    Route::put('/regions/regency/{id}', [RegionController::class, 'updateRegency'])->name('regions.update-regency');
    Route::post('/regions/district', [RegionController::class, 'storeDistrict'])->name('regions.store-district');
    Route::put('/regions/district/{id}', [RegionController::class, 'updateDistrict'])->name('regions.update-district');
    Route::post('/regions/village', [RegionController::class, 'storeVillage'])->name('regions.store-village');
    Route::put('/regions/village/{id}', [RegionController::class, 'updateVillage'])->name('regions.update-village');

});

// Manajemen akun hanya untuk Admin Provinsi.
Route::middleware(['auth', 'role:admin_provinsi', 'permission:manage-users'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
});
