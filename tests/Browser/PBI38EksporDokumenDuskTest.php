<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

/**
 * Laravel Dusk UI Verification untuk PBI-38: Ekspor Dokumen PDF/Excel (IFD-39).
 * Mencakup dialog ekspor, periode diterapkan vs belum diterapkan, pilihan Semua/kategori/kecamatan/format,
 * ekspor lintas 25 halaman dari halaman kedua, Batal, klik berulang saat proses, serta gagal & Coba Lagi.
 */
class PBI38EksporDokumenDuskTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    private function createFixture(): array
    {
        $suffix = uniqid();

        $admin = User::factory()->create([
            'name' => "Admin PBI38 {$suffix}",
            'email' => "admin.pbi38.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'admin',
            'is_active' => true,
        ]);

        $pimpinan = User::factory()->create([
            'name' => "Pimpinan PBI38 {$suffix}",
            'email' => "pimpinan.pbi38.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'pimpinan',
            'is_active' => true,
        ]);

        $warga = User::factory()->create([
            'name' => "Warga PBI38 {$suffix}",
            'email' => "warga.pbi38.{$suffix}@example.test",
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => 'BDG-P38',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::where('kecamatan_id', $kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-P38-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Rusak',
            'bobot_prioritas' => 3,
        ]);

        return compact('admin', 'pimpinan', 'warga', 'kecamatan', 'kelurahan', 'kategori', 'suffix');
    }

    public function test_dialog_ekspor_periode_diterapkan_batal_dan_ekspor_dari_halaman_kedua(): void
    {
        $fx = $this->createFixture();

        LaporanKerusakan::where('nomor_tiket', 'like', 'INFRA-P38D25-%')->delete();
        $base = CarbonImmutable::create(2024, 4, 10, 8, 0, 0, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        for ($i = 1; $i <= 25; $i++) {
            LaporanKerusakan::create([
                'nomor_tiket' => sprintf('INFRA-P38D25-%02d', $i),
                'warga_id' => $fx['warga']->id,
                'kelurahan_id' => $fx['kelurahan']->id,
                'kategori_id' => $fx['kategori']->id,
                'judul' => sprintf('Uji Ekspor PBI38 #%02d', $i),
                'deskripsi_kondisi' => 'Deskripsi kondisi uji ekspor 25 baris.',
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
            // 1. Admin membuka halaman ke-2 periode April 2024, mengubah input tanggal tanpa Tampilkan (TC38-02)
            $browser->loginAs($fx['admin'])
                ->visit('/admin/rekap?tanggal_mulai=2024-04-01&tanggal_akhir=2024-04-30&page=2')
                ->waitFor('@rekap-table')
                ->assertSee('Halaman 2 dari 2');

            $browser->script([
                "document.getElementById('tanggal_mulai').value = '2020-01-01';",
                "document.getElementById('tanggal_akhir').value = '2020-01-31';",
            ]);

            // Buka dialog Ekspor -> tetap memakai periode April 2024 yang sudah diterapkan, Semua Kategori, Semua Kecamatan
            $browser->click('@btn-open-export-dialog')
                ->waitFor('@export-dialog')
                ->assertSeeIn('@export-dialog-periode', '1–30 April 2024 (WIB)')
                ->assertSelected('@export-select-kategori', '')
                ->assertSelected('@export-select-kecamatan', '')
                ->assertRadioSelected('export_format', 'pdf');

            // 2. Uji Batal: ubah opsi lalu klik Batal -> dialog tertutup & input halaman tidak berubah (TC38-20)
            $browser->select('@export-select-kategori', (string) $fx['kategori']->id)
                ->radio('export_format', 'xlsx')
                ->click('@btn-export-batal')
                ->waitUntilMissing('@export-dialog')
                ->assertInputValue('#tanggal_mulai', '2020-01-01');

            // 3. Buka ulang -> reset kembali ke Semua; pilih XLSX lalu Unduh (TC38-04, TC38-05)
            $browser->click('@btn-open-export-dialog')
                ->waitFor('@export-dialog')
                ->assertSelected('@export-select-kategori', '')
                ->assertSelected('@export-select-kecamatan', '')
                ->radio('export_format', 'xlsx')
                ->click('@btn-export-unduh')
                ->waitFor('@export-success-banner', 15)
                ->assertSeeIn('@export-success-banner', '.xlsx');
        });
    }

    public function test_klik_unduh_berulang_indikator_proses_gagal_dan_coba_lagi(): void
    {
        $fx = $this->createFixture();

        $this->browse(function (Browser $browser) use ($fx) {
            $browser->loginAs($fx['pimpinan'])
                ->visit('/pimpinan/rekap?tanggal_mulai=2024-04-01&tanggal_akhir=2024-04-30')
                ->waitFor('@btn-open-export-dialog')
                ->click('@btn-open-export-dialog')
                ->waitFor('@export-dialog');

            // Pasang interceptor fetch deterministik untuk menguji klik berulang lalu gagal 500
            $browser->script([
                'window.__origFetch = window.fetch;',
                'window.__exportFetchCount = 0;',
                'window.__exportLastUrl = "";',
                'window.__resolveExportFetch = null;',
                'window.fetch = function(url, opts) {
                    if (String(url).includes("/rekap/ekspor")) {
                        window.__exportFetchCount++;
                        window.__exportLastUrl = String(url);
                        return new Promise((resolve) => {
                            window.__resolveExportFetch = () => {
                                resolve(new Response(JSON.stringify({ message: "Simulasi gangguan generator ekspor." }), {
                                    status: 500,
                                    headers: { "Content-Type": "application/json" }
                                }));
                            };
                        });
                    }
                    return window.__origFetch.apply(this, arguments);
                };',
            ]);

            // Klik Unduh lalu klik kembali saat masih berlangsung (TC38-21) -> indikator tampil, tombol nonaktif, hanya 1 request
            $browser->click('@btn-export-unduh')
                ->waitFor('@export-loading-indicator')
                ->assertDisabled('@btn-export-unduh');

            $browser->script(["document.querySelector('[dusk=\"btn-export-unduh\"]').click();"]);
            $countWhilePending = $browser->script('return window.__exportFetchCount;')[0];
            $this->assertSame(1, $countWhilePending);

            // Selesaikan permintaan dengan respons gagal 500 -> banner gagal & tombol Coba Lagi muncul (TC38-24, TC38-25)
            $browser->script(['if (window.__resolveExportFetch) window.__resolveExportFetch();']);
            $browser->waitFor('@export-error-banner', 10)
                ->assertSeeIn('@export-error-banner', 'Simulasi gangguan generator ekspor.')
                ->assertVisible('@btn-export-retry')
                ->assertEnabled('@btn-export-unduh');

            $countAfterFail = $browser->script('return window.__exportFetchCount;')[0];
            $failedUrl = $browser->script('return window.__exportLastUrl;')[0];
            $this->assertSame(1, $countAfterFail);
            $this->assertStringContainsString('format=pdf', $failedUrl);

            // Pulihkan fetch asli lalu klik Coba Lagi -> ekspor berhasil dengan filter & format sama (TC38-26)
            $browser->script(['window.fetch = window.__origFetch;']);
            $browser->click('@btn-export-retry')
                ->waitFor('@export-success-banner', 15)
                ->assertSeeIn('@export-success-banner', '.pdf');
        });
    }
}
