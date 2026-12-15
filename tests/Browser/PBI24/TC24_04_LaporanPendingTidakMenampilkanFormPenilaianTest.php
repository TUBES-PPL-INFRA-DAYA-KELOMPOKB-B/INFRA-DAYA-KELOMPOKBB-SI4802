<?php

namespace Tests\Browser\PBI24;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class TC24_04_LaporanPendingTidakMenampilkanFormPenilaianTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC24-04 / AC24-01: Laporan belum selesai (pending) -> form rating tidak muncul & POST bypass ditolak
    public function test_tc24_04_laporan_pending_tidak_menampilkan_form_penilaian_dan_menolak_post(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $lapPending = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji TC24-04 '.uniqid(),
            'deskripsi_kondisi' => 'Laporan masih menunggu verifikasi.',
            'latitude' => -6.89200000,
            'longitude' => 107.61800000,
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $lapPending) {
            $browser->visualLogin($warga)
                ->step('TC24-04: Membuka laporan berstatus Menunggu Verifikasi')
                ->visit(route('warga.laporan.show', $lapPending->id))
                ->waitForText($lapPending->nomor_tiket, 5)
                ->assertMissing('@btn-submit-umpan-balik')
                ->step('Menguji POST bypass penilaian pada laporan belum selesai');

            $postUrl = route('warga.laporan.umpan-balik', $lapPending->id);
            $status = $browser->script("
                return fetch('{$postUrl}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').content
                    },
                    body: JSON.stringify({ skor_rating: 5, ulasan: 'Bypass pending' })
                }).then(r => r.status);
            ")[0] ?? 0;

            $this->assertTrue(in_array($status, [403, 422], true), "Expected 403/422 on pending report, got {$status}");
            $browser->success('TC24-04 SELESAI: Form rating tidak muncul dan POST ditolak.');
        });

        $this->assertDatabaseMissing('umpan_balik', [
            'laporan_id' => $lapPending->id,
        ]);
    }
}
