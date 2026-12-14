<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * Laravel Dusk UI Verification untuk PBI-37: Rekap Laporan Periodik (IFD-38).
 * Mencakup periode awal, perubahan tanggal, Reset, keadaan kosong, pagination (25 laporan),
 * detail baca-saja, Kembali ke Rekap, dan pesan kesalahan validasi.
 */
class PBI37RekapLaporanPeriodikDuskTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    private function createTestFixture(): array
    {
        $suffix = uniqid();
        $admin = User::factory()->create([
            'name' => "Admin PBI37 {$suffix}",
            'email' => "admin.pbi37.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => "Pimpinan PBI37 {$suffix}",
            'email' => "pimpinan.pbi37.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'name' => "Warga PBI37 {$suffix}",
            'email' => "warga.pbi37.{$suffix}@example.test",
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P37',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::where('kecamatan_id', $kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-P37-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'bobot_prioritas' => 3,
        ]);

        return compact('admin', 'pimpinan', 'warga', 'kecamatan', 'kelurahan', 'kategori', 'suffix');
    }

    public function test_periode_awal_perubahan_tanggal_validasi_keadaan_kosong_dan_reset(): void
    {
        $fx = $this->createTestFixture();

        // Buat data khusus pada bulan Juli 2024 agar terisolasi dari data lain
        $julyTs = CarbonImmutable::create(2024, 7, 15, 10, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $reportJuly = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-P37-JUL-'.$fx['suffix'],
            'warga_id' => $fx['warga']->id,
            'kelurahan_id' => $fx['kelurahan']->id,
            'kategori_id' => $fx['kategori']->id,
            'judul' => 'Uji Rekap Juli '.$fx['suffix'],
            'deskripsi_kondisi' => 'Kondisi jalan berlubang untuk uji rekap periodik.',
            'latitude' => -6.885000,
            'longitude' => 107.613000,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'created_at' => $julyTs,
            'updated_at' => $julyTs,
        ]);

        $defaultPeriod = app(RekapService::class)->getDefaultPeriod();

        $this->browse(function (Browser $browser) use ($fx, $reportJuly, $defaultPeriod) {
            $browser->loginAs($fx['admin'])
                ->visit('/admin/rekap')
                ->waitFor('@rekap-meta-banner')
                ->assertSee('Periode Aktif:')
                ->assertSee('created_at')
                ->assertSee('WIB')
                ->assertInputValue('#tanggal_mulai', $defaultPeriod['tanggal_mulai'])
                ->assertInputValue('#tanggal_akhir', $defaultPeriod['tanggal_akhir']);

            // Uji validasi tanggal terbalik (mulai > akhir) -> pesan kesalahan & periode tidak diterapkan
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2024-07-31';",
                "document.getElementById('tanggal_akhir').value = '2024-07-01';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-validation-errors')
                ->assertSee('Tanggal mulai tidak boleh melebihi tanggal akhir.');

            // Uji validasi tanggal kosong -> pesan kesalahan muncul
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '';",
                "document.getElementById('tanggal_akhir').value = '2024-07-31';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-validation-errors')
                ->assertSee('Tanggal mulai wajib diisi.');

            // Terapkan periode valid Juli 2024 -> data Juli tampil
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2024-07-01';",
                "document.getElementById('tanggal_akhir').value = '2024-07-31';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-table')
                ->assertSee($reportJuly->nomor_tiket)
                ->assertSee('Periode Aktif: 1–31 Juli 2024 (WIB)');

            // Uji periode kosong (Januari 2020) -> tampil pesan kosong & persentase "—"
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2020-01-01';",
                "document.getElementById('tanggal_akhir').value = '2020-01-31';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-empty-state')
                ->assertSee('Tidak ada laporan pada periode ini')
                ->assertSeeIn('@stat-total', '0')
                ->assertSeeIn('@stat-persentase', '—');

            // Klik Reset -> kembali ke periode awal bulan berjalan WIB
            $browser->click('@btn-reset-rekap')
                ->waitFor('@rekap-meta-banner')
                ->assertInputValue('#tanggal_mulai', $defaultPeriod['tanggal_mulai'])
                ->assertInputValue('#tanggal_akhir', $defaultPeriod['tanggal_akhir']);
        });
    }

    public function test_pagination_25_laporan_detail_baca_saja_dan_kembali_ke_rekap(): void
    {
        $fx = $this->createTestFixture();

        // Bersihkan sisa data D25 dari run sebelumnya karena PreservedDatabaseMigrations tidak rollback
        LaporanKerusakan::where('nomor_tiket', 'like', 'INFRA-D25-%')->delete();

        // Buat tepat 25 laporan di bulan Mei 2024 agar tidak tercampur data seeder
        $base = CarbonImmutable::create(2024, 5, 10, 9, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        $reports = [];
        for ($i = 1; $i <= 25; $i++) {
            $reports[] = LaporanKerusakan::create([
                'nomor_tiket' => sprintf('INFRA-D25-%s-%02d', $fx['suffix'], $i),
                'warga_id' => $fx['warga']->id,
                'kelurahan_id' => $fx['kelurahan']->id,
                'kategori_id' => $fx['kategori']->id,
                'judul' => sprintf('Laporan Paginasi #%02d (%s)', $i, $fx['suffix']),
                'deskripsi_kondisi' => 'Deskripsi kondisi laporan untuk uji pagination 25 baris.',
                'latitude' => -6.890000,
                'longitude' => 107.610000,
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $i <= 10 ? 'selesai' : 'diproses',
                'prioritas' => 'sedang',
                'created_at' => $base->addMinutes($i),
                'updated_at' => $base->addMinutes($i),
            ]);
        }

        $oldestReport = $reports[0]; // Urutan ke-25 -> ada di halaman 2

        $this->browse(function (Browser $browser) use ($fx, $oldestReport) {
            $browser->loginAs($fx['pimpinan'])
                ->visit('/pimpinan/rekap?tanggal_mulai=2024-05-01&tanggal_akhir=2024-05-31')
                ->waitFor('@rekap-table')
                ->assertSeeIn('@stat-total', '25')
                ->assertSeeIn('@stat-selesai', '10')
                ->assertSeeIn('@stat-persentase', '40%')
                ->assertSee('Halaman 1 dari 2');

            // Verifikasi halaman 1 berisi tepat 20 baris
            $rowCountPage1 = $browser->script("return document.querySelectorAll('[dusk=\"rekap-table\"] tbody tr').length;")[0];
            $this->assertSame(20, $rowCountPage1);

            // Pindah ke halaman 2
            $browser->visit('/pimpinan/rekap?tanggal_mulai=2024-05-01&tanggal_akhir=2024-05-31&page=2')
                ->waitFor('@rekap-table')
                ->assertSee('Halaman 2 dari 2')
                ->assertSeeIn('@stat-total', '25')
                ->assertSee($oldestReport->nomor_tiket);

            // Verifikasi halaman 2 berisi tepat 5 baris
            $rowCountPage2 = $browser->script("return document.querySelectorAll('[dusk=\"rekap-table\"] tbody tr').length;")[0];
            $this->assertSame(5, $rowCountPage2);

            // Buka detail laporan dari halaman 2 -> cek mode baca -> klik Kembali ke Rekap -> periode & halaman 2 dipertahankan
            $browser->click('@btn-detail-'.$oldestReport->id)
                ->waitFor('@badge-mode-baca')
                ->assertSee('Mode Baca-Saja')
                ->assertSee($oldestReport->nomor_tiket)
                ->assertSee($oldestReport->judul)
                ->click('@btn-kembali-rekap')
                ->waitFor('@rekap-table')
                ->assertSee('Halaman 2 dari 2')
                ->assertInputValue('#tanggal_mulai', '2024-05-01')
                ->assertInputValue('#tanggal_akhir', '2024-05-31');

            // Terapkan periode baru dari halaman 2 -> kembali ke halaman 1
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2024-05-10';",
                "document.getElementById('tanggal_akhir').value = '2024-05-10';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-table')
                ->assertSee('Halaman 1 dari 2');
        });
    }
}
