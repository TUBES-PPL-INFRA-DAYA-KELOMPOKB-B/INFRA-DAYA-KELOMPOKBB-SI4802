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
 * Laravel Dusk UI Verification untuk PBI-39: Rekapitulasi per Kategori (IFD-40).
 * Mencakup periode awal, perubahan tanggal, Reset, tabel, grafik, rincian kategori (D25),
 * pagination, Kembali ke Rekapitulasi, pesan kesalahan, dan tangkapan layar visual grafik.
 */
class PBI39RekapitulasiPerKategoriDuskTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    private function createFixture(): array
    {
        $suffix = uniqid();

        $admin = User::factory()->create([
            'name' => "Admin PBI39 {$suffix}",
            'email' => "admin.pbi39.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => "Pimpinan PBI39 {$suffix}",
            'email' => "pimpinan.pbi39.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'name' => "Warga PBI39 {$suffix}",
            'email' => "warga.pbi39.{$suffix}@example.test",
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P39',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::where('kecamatan_id', $kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-P39-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $katTarget = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'bobot_prioritas' => 3,
        ]);

        return compact('admin', 'pimpinan', 'warga', 'kecamatan', 'kelurahan', 'katTarget', 'suffix');
    }

    public function test_periode_awal_perubahan_tanggal_grafik_keadaan_kosong_dan_reset(): void
    {
        $fx = $this->createFixture();
        $defaultPeriod = app(RekapService::class)->getDefaultPeriod();

        $this->browse(function (Browser $browser) use ($fx, $defaultPeriod) {
            $browser->loginAs($fx['admin'])
                ->visit('/admin/rekap-kategori')
                ->waitFor('@rekap-kategori-meta-banner')
                ->assertSee('Rekapitulasi Laporan per Kategori')
                ->assertSee('created_at')
                ->assertSee('WIB')
                ->assertVisible('@rekap-kategori-table')
                ->assertInputValue('#tanggal_mulai', $defaultPeriod['tanggal_mulai'])
                ->assertInputValue('#tanggal_akhir', $defaultPeriod['tanggal_akhir']);

            // Uji validasi tanggal terbalik -> pesan kesalahan tampil tanpa menerapkan periode baru
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2024-03-31';",
                "document.getElementById('tanggal_akhir').value = '2024-03-01';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-kategori-validation-errors')
                ->assertSee('Tanggal mulai tidak boleh melebihi tanggal akhir.');

            // Uji periode kosong (Januari 2020) -> grafik keadaan tanpa data & persentase "—"
            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2020-01-01';",
                "document.getElementById('tanggal_akhir').value = '2020-01-31';",
            ]);
            $browser->click('@btn-terapkan-filter')
                ->waitFor('@rekap-kategori-chart-empty')
                ->assertSee('Tidak ada laporan pada periode ini')
                ->assertSeeIn('@overall-total', '0')
                ->assertSeeIn('@overall-persentase', '—');

            // Reset -> kembali ke periode awal WIB
            $browser->click('@btn-reset-rekap-kategori')
                ->waitFor('@rekap-kategori-meta-banner')
                ->assertInputValue('#tanggal_mulai', $defaultPeriod['tanggal_mulai'])
                ->assertInputValue('#tanggal_akhir', $defaultPeriod['tanggal_akhir']);
        });
    }

    public function test_tabel_grafik_rincian_25_laporan_pagination_dan_kembali_ke_rekapitulasi(): void
    {
        $fx = $this->createFixture();

        LaporanKerusakan::where('nomor_tiket', 'like', 'INFRA-P39D25-%')->delete();
        $base = CarbonImmutable::create(2024, 3, 10, 8, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        for ($i = 1; $i <= 25; $i++) {
            LaporanKerusakan::create([
                'nomor_tiket' => sprintf('INFRA-P39D25-%02d', $i),
                'warga_id' => $fx['warga']->id,
                'kelurahan_id' => $fx['kelurahan']->id,
                'kategori_id' => $fx['katTarget']->id,
                'judul' => sprintf('Uji Kategori PBI39 #%02d', $i),
                'deskripsi_kondisi' => 'Deskripsi kondisi uji rekapitulasi kategori.',
                'latitude' => -6.890000,
                'longitude' => 107.610000,
                'foto_bukti_sebelum' => 'laporan/sebelum/sample.jpg',
                'status' => $i <= 10 ? 'selesai' : 'diproses',
                'prioritas' => 'sedang',
                'created_at' => $base->addMinutes($i),
                'updated_at' => $base->addMinutes($i),
            ]);
        }

        $this->browse(function (Browser $browser) use ($fx) {
            $browser->loginAs($fx['pimpinan'])
                ->resize(1440, 1200)
                ->visit('/pimpinan/rekap-kategori?tanggal_mulai=2024-03-01&tanggal_akhir=2024-03-31')
                ->waitFor('@rekap-kategori-chart')
                ->assertSeeIn('@overall-total', '25')
                ->assertSeeIn('@overall-persentase', '40%')
                ->assertSeeIn('@cell-total-'.$fx['katTarget']->id, '25')
                ->assertSeeIn('@chart-bar-'.$fx['katTarget']->id, '25')
                ->scrollIntoView('@rekap-kategori-chart-card')
                ->screenshot('pbi39_chart_dan_tabel_desktop');

            // Buka rincian kategori -> halaman 1 berisi 20 baris
            $browser->click('@btn-lihat-laporan-'.$fx['katTarget']->id)
                ->waitFor('@rekap-kategori-detail-table')
                ->assertSee('Halaman 1 dari 2')
                ->assertSeeIn('@detail-cat-total', '25');

            $rowsPage1 = $browser->script("return document.querySelectorAll('[dusk=\"rekap-kategori-detail-table\"] tbody tr').length;")[0];
            $this->assertSame(20, $rowsPage1);

            // Halaman 2 berisi 5 baris, ringkasan tetap 25
            $browser->visit('/pimpinan/rekap-kategori/'.$fx['katTarget']->id.'?tanggal_mulai=2024-03-01&tanggal_akhir=2024-03-31&page=2')
                ->waitFor('@rekap-kategori-detail-table')
                ->assertSee('Halaman 2 dari 2')
                ->assertSeeIn('@detail-cat-total', '25')
                ->screenshot('pbi39_rincian_kategori_page2');

            $rowsPage2 = $browser->script("return document.querySelectorAll('[dusk=\"rekap-kategori-detail-table\"] tbody tr').length;")[0];
            $this->assertSame(5, $rowsPage2);

            // Kembali ke Rekapitulasi mempertahankan periode 2024-03-01..2024-03-31
            $browser->click('@btn-kembali-rekap-kategori')
                ->waitFor('@rekap-kategori-table')
                ->assertInputValue('#tanggal_mulai', '2024-03-01')
                ->assertInputValue('#tanggal_akhir', '2024-03-31');
        });
    }
}
