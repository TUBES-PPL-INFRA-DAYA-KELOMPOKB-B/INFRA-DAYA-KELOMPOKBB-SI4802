<?php

use App\Models\KategoriInfrastruktur;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

$defaultWargaEmail = 'warga@bandung.go.id';

/**
 * PBI-07 & PBI-08: Buat laporan baru untuk akun Warga Pelapor di localhost (infradaya_dev)
 */
Artisan::command('pbi:buat-laporan', function () use ($defaultWargaEmail) {
    $warga = User::where('email', $defaultWargaEmail)->first();
    if (! $warga) {
        $this->error('User warga@bandung.go.id belum ditemukan. Jalankan php artisan db:seed terlebih dahulu.');

        return 1;
    }

    $kategori = KategoriInfrastruktur::first();
    $kelurahan = Kelurahan::where('nama_kelurahan', 'Dago')->first() ?? Kelurahan::first();

    $todayCount = LaporanKerusakan::whereDate('created_at', now()->toDateString())->count() + 1;
    $nomorTiket = sprintf('INFRA-%s-%04d', now()->format('Ymd'), $todayCount);

    $laporan = LaporanKerusakan::create([
        'nomor_tiket' => $nomorTiket,
        'warga_id' => $warga->id,
        'kelurahan_id' => $kelurahan->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Jalan Berlubang di Dekat Simpang Dago (Uji Live)',
        'deskripsi_kondisi' => 'Terdapat lubang berdiameter 50cm dan kedalaman 15cm di jalur utama Dago yang membahayakan pengendara motor.',
        'latitude' => -6.88540000,
        'longitude' => 107.61360000,
        'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
        'status' => 'menunggu_verifikasi',
    ]);

    RiwayatStatus::create([
        'laporan_id' => $laporan->id,
        'user_id' => $warga->id,
        'status' => 'menunggu_verifikasi',
        'keterangan' => 'Laporan kerusakan diajukan oleh warga pelapor.',
    ]);

    $this->info("✅ Berhasil membuat laporan baru untuk {$warga->name} ({$warga->email})!");
    $this->line("📋 Nomor Tiket : <fg=cyan>{$laporan->nomor_tiket}</>");
    $this->line("📌 Judul       : {$laporan->judul}");
    $this->line("🏷️ Status      : <fg=yellow>Menunggu Verifikasi</>");
    $this->line("📍 Lokasi      : {$kelurahan->nama_kelurahan} ({$laporan->latitude}, {$laporan->longitude})");
    $this->line('');
    $this->info('👉 Silakan buka browser Anda di http://127.0.0.1:8000/warga/laporan-saya untuk melihat laporan ini!');

    return 0;
})->purpose('PBI-07 & PBI-08: Buat laporan baru untuk akun Warga Pelapor di localhost');

/**
 * PBI-09: Ubah judul dan deskripsi laporan warga di localhost
 */
Artisan::command('pbi:ubah-laporan', function () use ($defaultWargaEmail) {
    $warga = User::where('email', $defaultWargaEmail)->first();
    $laporan = LaporanKerusakan::where('warga_id', $warga?->id)
        ->where('status', 'menunggu_verifikasi')
        ->latest()
        ->first();

    if (! $laporan) {
        $this->error('Tidak ditemukan laporan berstatus "menunggu_verifikasi" untuk warga@bandung.go.id.');
        $this->line('Jalankan: php artisan pbi:buat-laporan terlebih dahulu.');

        return 1;
    }

    $laporan->update([
        'judul' => 'Jalan Berlubang di Simpang Dago [Telah Diperbarui Pelapor]',
        'deskripsi_kondisi' => 'Deskripsi diperbarui pelapor: lubang semakin melebar dan tergenang air setelah hujan deras semalam.',
    ]);

    $this->info("✅ Berhasil memperbarui laporan {$laporan->nomor_tiket}!");
    $this->line("📌 Judul Baru     : <fg=green>{$laporan->judul}</>");
    $this->line("📝 Deskripsi Baru : {$laporan->deskripsi_kondisi}");
    $this->line('');
    $this->info('👉 Silakan refresh browser Anda di http://127.0.0.1:8000/warga/laporan-saya untuk melihat perubahan!');

    return 0;
})->purpose('PBI-09: Ubah judul dan deskripsi laporan warga di localhost');

/**
 * PBI-09: Batalkan laporan warga di localhost dengan alasan pembatalan
 */
Artisan::command('pbi:batal-laporan', function () use ($defaultWargaEmail) {
    $warga = User::where('email', $defaultWargaEmail)->first();
    $laporan = LaporanKerusakan::where('warga_id', $warga?->id)
        ->where('status', 'menunggu_verifikasi')
        ->latest()
        ->first();

    if (! $laporan) {
        $this->error('Tidak ditemukan laporan berstatus "menunggu_verifikasi" untuk dibatalkan.');

        return 1;
    }

    $laporan->update([
        'status' => 'dibatalkan',
        'alasan_pembatalan' => 'Kerusakan aspal telah diperbaiki sementara secara gotong royong oleh warga setempat.',
    ]);

    RiwayatStatus::create([
        'laporan_id' => $laporan->id,
        'user_id' => $warga->id,
        'status' => 'dibatalkan',
        'keterangan' => 'Laporan dibatalkan oleh warga: '.$laporan->alasan_pembatalan,
    ]);

    $this->info("✅ Berhasil membatalkan laporan {$laporan->nomor_tiket}!");
    $this->line('🏷️ Status Baru : <fg=red>Dibatalkan</>');
    $this->line("💬 Alasan      : {$laporan->alasan_pembatalan}");
    $this->line('');
    $this->info("👉 Silakan refresh browser Anda di http://127.0.0.1:8000/warga/laporan-saya untuk melihat badge 'Dibatalkan'!");

    return 0;
})->purpose('PBI-09: Batalkan laporan warga di localhost dengan alasan');

/**
 * Cek status seluruh laporan akun Warga Pelapor
 */
Artisan::command('pbi:status-laporan', function () use ($defaultWargaEmail) {
    $warga = User::where('email', $defaultWargaEmail)->first();
    if (! $warga) {
        $this->error('User warga@bandung.go.id tidak ditemukan.');

        return 1;
    }

    $laporanList = LaporanKerusakan::where('warga_id', $warga->id)->latest()->get();

    $this->info("=== DAFTAR LAPORAN AKUN: {$warga->name} ({$warga->email}) ===");
    if ($laporanList->isEmpty()) {
        $this->warn('Belum ada laporan. Jalankan: php artisan pbi:buat-laporan');

        return 0;
    }

    foreach ($laporanList as $i => $lap) {
        $color = match ($lap->status) {
            'menunggu_verifikasi' => 'yellow',
            'diproses' => 'cyan',
            'selesai' => 'green',
            'dibatalkan' => 'red',
            default => 'white',
        };
        $this->line(sprintf(
            '[%d] %s | <fg=%s>%-19s</> | %s',
            $i + 1,
            $lap->nomor_tiket,
            $color,
            $lap->status,
            $lap->judul
        ));
    }

    return 0;
})->purpose('Cek daftar dan status laporan milik Warga Pelapor di localhost');
