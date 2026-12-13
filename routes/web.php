<?php

use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\KecamatanController;
use App\Http\Controllers\Admin\KelurahanController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerifikasiController;
use App\Http\Controllers\Api\WilayahController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Warga\LaporanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - INFRA-DAYA Kota Bandung
|--------------------------------------------------------------------------
*/

// Halaman Publik Warga
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/peta-publik', function () {
    return view('welcome');
})->name('peta.publik');

Route::get('/lacak-tiket', function () {
    return view('welcome');
})->name('tracking.publik');

// Dashboard Utama Terotentikasi
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// API Endpoint Publik / Web
Route::get('/api/wilayah/kecamatan/{id}/kelurahan', [WilayahController::class, 'kelurahanByKecamatan'])->name('api.wilayah.kelurahan');

// Profil Pengguna
Route::middleware('auth')->group(function () {
    // PBI-34: Endpoint JSON Grafik Tren per Periode (khusus Admin DSDABM & Pimpinan)
    Route::middleware('role:admin,pimpinan')
        ->get('/dashboard/grafik-tren', [DashboardController::class, 'trendData'])
        ->name('dashboard.grafik-tren');

    // PBI-35: Endpoint JSON Tabel Ranking Kecamatan (khusus Admin DSDABM & Pimpinan)
    Route::middleware('role:admin,pimpinan')
        ->get('/dashboard/ranking-kecamatan', [DashboardController::class, 'rankingKecamatanData'])
        ->name('dashboard.ranking-kecamatan');

    // PBI-36: Endpoint JSON Indikator KPI Dinas (khusus Admin DSDABM & Pimpinan)
    Route::middleware('role:admin,pimpinan')
        ->get('/dashboard/kpi-dinas', [DashboardController::class, 'kpiDinasData'])
        ->name('dashboard.kpi-dinas');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Route Warga
    Route::middleware('role:warga')->prefix('warga')->name('warga.')->group(function () {
        Route::get('/laporan-saya', [LaporanController::class, 'index'])->name('laporan.saya');
        Route::get('/lapor', [LaporanController::class, 'create'])->name('laporan.create');
        Route::post('/lapor', [LaporanController::class, 'store'])->name('laporan.store');
        Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
        Route::get('/laporan/{laporan}/edit', [LaporanController::class, 'edit'])->name('laporan.edit');
        Route::put('/laporan/{laporan}', [LaporanController::class, 'update'])->name('laporan.update');
        Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy'])->name('laporan.destroy');
    });

    // Route Admin DSDABM
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('kecamatan', KecamatanController::class)->except(['show']);
        Route::resource('kelurahan', KelurahanController::class)->except(['show']);
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('kategori', KategoriController::class)->except(['show']);
        // PBI-13: Daftar Aduan & Filter Laporan Masuk
        Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
        // PBI-14: Verifikasi Detail Aduan, Terima & Tolak Laporan
        Route::get('/verifikasi/{id}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
        Route::post('/verifikasi/{id}/setujui', [VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
        Route::post('/verifikasi/{id}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
        // PBI-15: Penetapan & Pembaruan Skala Prioritas Penanganan
        Route::patch('/verifikasi/{id}/prioritas', [VerifikasiController::class, 'updatePrioritas'])->name('verifikasi.prioritas');
        Route::get('/disposisi', fn () => redirect()->route('dashboard'))->name('disposisi.index');
        Route::get('/rekap', fn () => redirect()->route('dashboard'))->name('rekap.index');
    });

    // Route Petugas Lapangan
    Route::middleware('role:petugas')->prefix('petugas')->name('petugas.')->group(function () {
        Route::get('/tugas', fn () => redirect()->route('dashboard'))->name('tugas.index');
    });

    // Route Pimpinan Eksekutif
    Route::middleware('role:pimpinan')->prefix('pimpinan')->name('pimpinan.')->group(function () {
        Route::get('/sla', [DashboardController::class, 'index'])->name('sla.index');
        Route::get('/peta', fn () => redirect()->route('dashboard'))->name('peta.index');
        Route::get('/rekap', fn () => redirect()->route('dashboard'))->name('rekap.index');
    });
});

require __DIR__.'/auth.php';
