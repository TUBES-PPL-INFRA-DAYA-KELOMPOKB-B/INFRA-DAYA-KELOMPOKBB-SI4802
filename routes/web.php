<?php

use App\Http\Controllers\Admin\DisposisiController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\KecamatanController;
use App\Http\Controllers\Admin\KelurahanController;
use App\Http\Controllers\Admin\PetugasController;
use App\Http\Controllers\Admin\RekapController;
use App\Http\Controllers\Admin\RekapKategoriController;
use App\Http\Controllers\Admin\SuratTugasController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserLogController;
use App\Http\Controllers\Admin\VerifikasiController;
use App\Http\Controllers\Api\WilayahController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Pimpinan\SlaController as PimpinanSlaController;
use App\Http\Controllers\Pimpinan\SlaStandarController as PimpinanSlaStandarController;
use App\Http\Controllers\KomentarController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Petugas\TugasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Publik\LaporanPublikController;
use App\Http\Controllers\Publik\PetaPublikController;
use App\Http\Controllers\Publik\TrackingController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\Warga\LaporanController;
use App\Http\Controllers\KomentarLaporanController;
use App\Http\Controllers\Warga\NotifikasiController as WargaNotifikasiController;
use App\Http\Controllers\Warga\PenilaianController;
use App\Http\Controllers\Warga\UmpanBalikController;

/*
|--------------------------------------------------------------------------
| Web Routes - INFRA-DAYA Kota Bandung
|--------------------------------------------------------------------------
*/

defined('WARGA_LAPORAN_DETAIL_URI') || define('WARGA_LAPORAN_DETAIL_URI', '/laporan/{laporan}');
defined('PROFILE_URI') || define('PROFILE_URI', '/profile');

// Halaman Publik Warga
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Daftar Laporan Publik
Route::get('/laporan-publik', [LaporanPublikController::class, 'index'])
    ->name('laporan.publik.index');

// Detail Laporan Publik
Route::get('/laporan-publik/{laporan}', [LaporanPublikController::class, 'show'])
    ->name('laporan.publik.show');Route::get('/peta-publik', [PetaPublikController::class, 'index'])
    ->name('peta.publik');

Route::get('/api/peta-publik/markers', [PetaPublikController::class, 'markers'])
    ->name('api.peta.markers');

Route::get('/lacak-tiket/{nomor_tiket?}', [TrackingController::class, 'index'])
    ->name('tracking.publik');

// Dashboard Utama Terotentikasi
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// API Endpoint Publik / Web
Route::get('/api/wilayah/kecamatan/{id}/kelurahan', [WilayahController::class, 'kelurahanByKecamatan'])
    ->name('api.wilayah.kelurahan');

// Pelaporan Kerusakan Warga (Terbuka untuk Publik/Guest tanpa login maupun Warga terotentikasi)
Route::prefix('warga')->name('warga.')->group(function () {
    Route::get('/pilih-wilayah', [LaporanController::class, 'pilihWilayah'])
        ->name('laporan.pilih-wilayah');

    Route::get('/lapor', [LaporanController::class, 'create'])
        ->name('laporan.create');

    Route::post('/lapor', [LaporanController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('laporan.store');
});

// Profil Pengguna dan Route Terotentikasi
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

    // Profil Pengguna
    Route::get(PROFILE_URI, [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch(PROFILE_URI, [ProfileController::class, 'update'])->name('profile.update');
    Route::delete(PROFILE_URI, [ProfileController::class, 'destroy'])->name('profile.destroy');

    // PBI-22: Sistem Notifikasi Internal
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
    Route::post('/notifikasi/tandai-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.tandai-semua');

    // PBI-29: Kolom Komentar Laporan (Multi-peran: Warga Pelapor, Admin DSDABM, Petugas Lapangan)
    Route::get('/laporan/{laporan}/komentar', [KomentarLaporanController::class, 'show'])->name('laporan.komentar.show');
    Route::post('/laporan/{laporan}/komentar', [KomentarLaporanController::class, 'store'])->name('laporan.komentar.store');

    // Route Warga Terotentikasi (Riwayat, Edit, Pembatalan, Penilaian, dan Notifikasi)
    Route::middleware('role:warga')->prefix('warga')->name('warga.')->group(function () {
        Route::get('/laporan-saya', [LaporanController::class, 'index'])->name('laporan.saya');
        Route::get(WARGA_LAPORAN_DETAIL_URI, [LaporanController::class, 'show'])->name('laporan.show');
        Route::get('/laporan/{laporan}/edit', [LaporanController::class, 'edit'])->name('laporan.edit');
        Route::put(WARGA_LAPORAN_DETAIL_URI, [LaporanController::class, 'update'])->name('laporan.update');
        Route::delete(WARGA_LAPORAN_DETAIL_URI, [LaporanController::class, 'destroy'])->name('laporan.destroy');
        Route::post('/laporan/{laporan}/batal', [LaporanController::class, 'destroy'])->name('laporan.batal');
        Route::post('/laporan/{laporan}/umpan-balik', [UmpanBalikController::class, 'store'])->name('laporan.umpan-balik');

        // PBI-30: Penilaian Hasil Perbaikan (Rating & Ulasan)
        Route::get('/laporan/{laporan}/penilaian', [PenilaianController::class, 'show'])->name('laporan.penilaian');
        Route::post('/laporan/{laporan}/penilaian', [PenilaianController::class, 'store'])->name('laporan.penilaian.store');

        // PBI-28: Sistem Notifikasi Status Laporan
        Route::get('/notifikasi', [WargaNotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/{notifikasi}/baca', [WargaNotifikasiController::class, 'read'])->name('notifikasi.read');
        Route::post('/notifikasi/baca-semua', [WargaNotifikasiController::class, 'markAllRead'])->name('notifikasi.read-all');
    });

    // Route Admin DSDABM
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::resource('kecamatan', KecamatanController::class)
                ->except(['show']);

            Route::resource('kelurahan', KelurahanController::class)
                ->except(['show']);

            Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
                ->name('users.toggle-active');

            Route::patch('users/{user}/role', [UserController::class, 'updateRole'])
                ->name('users.update-role');

            Route::get('user-logs', [UserLogController::class, 'index'])
                ->name('user-logs.index');

            Route::resource('users', UserController::class);

            Route::resource('kategori', KategoriController::class)
                ->except(['show']);

            // PBI-17: Kelola Petugas Lapangan (IFD-18)
            Route::get('/petugas', [PetugasController::class, 'index'])
                ->name('petugas.index');

            Route::get('/petugas/create', [PetugasController::class, 'create'])
                ->name('petugas.create');

            Route::post('/petugas', [PetugasController::class, 'store'])
                ->name('petugas.store');

            Route::get('/petugas/{id}', [PetugasController::class, 'show'])
                ->name('petugas.show');

            Route::get('/petugas/{id}/edit', [PetugasController::class, 'edit'])
                ->name('petugas.edit');

            Route::put('/petugas/{id}', [PetugasController::class, 'update'])
                ->name('petugas.update');

            Route::patch('/petugas/{id}/toggle-status', [PetugasController::class, 'toggleStatus'])
                ->name('petugas.toggle-status');

            // PBI-13: Daftar Aduan & Filter Laporan Masuk
            Route::get('/verifikasi', [VerifikasiController::class, 'index'])
                ->name('verifikasi.index');

            // PBI-14: Verifikasi Detail Aduan, Terima & Tolak Laporan
            Route::get('/verifikasi/{id}', [VerifikasiController::class, 'show'])
                ->name('verifikasi.show');

            Route::post('/verifikasi/{id}/setujui', [VerifikasiController::class, 'setujui'])
                ->name('verifikasi.setujui');

            Route::post('/verifikasi/{id}/tolak', [VerifikasiController::class, 'tolak'])
                ->name('verifikasi.tolak');

            // PBI-15: Penetapan & Pembaruan Skala Prioritas Penanganan
            Route::patch('/verifikasi/{id}/prioritas', [VerifikasiController::class, 'updatePrioritas'])
                ->name('verifikasi.prioritas');

            // PBI-42: Perhitungan & Pembaruan Skor Prioritas Pendukung
            Route::post('/verifikasi/hitung-ulang-skor', [VerifikasiController::class, 'hitungSemuaSkor'])
                ->name('verifikasi.hitung-semua-skor');

            Route::post('/verifikasi/{id}/hitung-skor', [VerifikasiController::class, 'hitungSkor'])
                ->whereNumber('id')
                ->name('verifikasi.hitung-skor');

            // Fase 6: Disposisi Penugasan & Surat Tugas PDF
            Route::get('/disposisi', [DisposisiController::class, 'index'])
                ->name('disposisi.index');

            Route::get('/disposisi/create', [DisposisiController::class, 'create'])
                ->name('disposisi.create');

            Route::post('/disposisi', [DisposisiController::class, 'store'])
                ->name('disposisi.store');

            Route::get('/disposisi/{id}', [DisposisiController::class, 'show'])
                ->name('disposisi.show');

            Route::get('/disposisi/{id}/pdf', [DisposisiController::class, 'cetakPdf'])
                ->name('disposisi.pdf');

            // PBI-18: Pencetakan Surat Tugas (IFD-17)
Route::get('/surat-tugas', [SuratTugasController::class, 'index'])
    ->name('surat-tugas.index');

Route::get('/surat-tugas/{id}', [SuratTugasController::class, 'show'])
    ->name('surat-tugas.show');

Route::get('/surat-tugas/{id}/pdf', [SuratTugasController::class, 'pdf'])
    ->name('surat-tugas.pdf');

Route::get('/surat-tugas/{id}/cetak', [SuratTugasController::class, 'cetak'])
    ->name('surat-tugas.cetak');

            // Fase 11 & PBI-37: Rekap Laporan Periodik & Ekspor
            Route::get('/rekap', [RekapController::class, 'index'])
                ->name('rekap.index');

            Route::get('/rekap/excel', [RekapController::class, 'exportExcel'])
                ->name('rekap.excel');

            Route::get('/rekap/pdf', [RekapController::class, 'exportPdf'])
                ->name('rekap.pdf');

            Route::get('/rekap/ekspor', [RekapController::class, 'ekspor'])
                ->name('rekap.ekspor');

            Route::get('/rekap/{id}', [RekapController::class, 'show'])
                ->name('rekap.show');

            // PBI-39: Rekapitulasi per Kategori (IFD-40)
            Route::get('/rekap-kategori', [RekapKategoriController::class, 'index'])
                ->name('rekap-kategori.index');

            Route::get('/rekap-kategori/{kategori}', [RekapKategoriController::class, 'show'])
                ->name('rekap-kategori.show');
        });

    // Route Petugas Lapangan (PBI-19, PBI-20, PBI-21)
    Route::middleware('role:petugas')
        ->prefix('petugas')
        ->name('petugas.')
        ->group(function () {

            Route::get('/tugas', [TugasController::class, 'index'])
                ->name('tugas.index');

            Route::get('/tugas/{id}', [TugasController::class, 'show'])
                ->name('tugas.show');

            Route::post('/tugas/{id}/terima', [TugasController::class, 'acceptTask'])
                ->name('tugas.terima');

            Route::post('/tugas/{id}/mulai', [TugasController::class, 'mulai'])
                ->name('tugas.mulai');

            Route::post('/tugas/{id}/progres', [TugasController::class, 'updateProgres'])
                ->name('tugas.progres');

            Route::post('/tugas/{id}/selesai', [TugasController::class, 'selesai'])
                ->name('tugas.selesai');

            Route::post('/tugas/{id}/complete', [TugasController::class, 'completeTask'])
                ->name('tugas.complete');
        });

    // PBI-31, PBI-32, PBI-33: Dashboard SLA (Admin DSDABM & Pimpinan sesuai PRD Bagian 5 & 9.1)
    Route::middleware('role:admin,pimpinan')->group(function () {
        Route::get('/sla', [PimpinanSlaController::class, 'index'])->name('sla.index');
        Route::get('/sla/data', [PimpinanSlaController::class, 'data'])->name('sla.data');
        Route::get('/sla/standar', [PimpinanSlaStandarController::class, 'index'])->name('sla.standar.index');
    });

    // PBI-33: Simpan perubahan standar target waktu SLA (khusus Admin DSDABM)
    Route::middleware('role:admin')->group(function () {
        Route::put('/sla/standar', [PimpinanSlaStandarController::class, 'update'])->name('sla.standar.update');
    });

    // Route Pimpinan Eksekutif
    Route::middleware('role:pimpinan,admin')
        ->prefix('pimpinan')
        ->name('pimpinan.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/sla', [PimpinanSlaController::class, 'index'])
                ->name('sla.index');

            Route::get('/peta', [PetaPublikController::class, 'index'])
                ->name('peta.index');

            Route::get('/rekap', [RekapController::class, 'index'])
                ->name('rekap.index');

            Route::get('/rekap/excel', [RekapController::class, 'exportExcel'])
                ->name('rekap.excel');

            Route::get('/rekap/pdf', [RekapController::class, 'exportPdf'])
                ->name('rekap.pdf');

            Route::get('/rekap/ekspor', [RekapController::class, 'ekspor'])
                ->name('rekap.ekspor');

            Route::get('/rekap/{id}', [RekapController::class, 'show'])
                ->name('rekap.show');

            // PBI-39: Rekapitulasi per Kategori (IFD-40)
            Route::get('/rekap-kategori', [RekapKategoriController::class, 'index'])
                ->name('rekap-kategori.index');

            Route::get('/rekap-kategori/{kategori}', [RekapKategoriController::class, 'show'])
                ->name('rekap-kategori.show');
        });
});

// Dynamic file server for uploads
// Ensures uploaded images work seamlessly in serverless/Vercel
Route::get('/storage/{path}', [StorageFileController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.file');

require __DIR__.'/auth.php';