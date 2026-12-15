<?php

namespace Tests\Browser\PBI24;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\UmpanBalik;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;

class TC24_03_LaporanSudahDinilaiMenolakPostBypassTest extends DuskTestCase
{
    use PreservedDatabaseMigrations;

    // TC24-03 / AC24-05: Laporan sudah dinilai -> form hilang & POST bypass ditolak tanpa duplikasi data
    public function test_tc24_03_laporan_sudah_dinilai_menolak_post_bypass(): void
    {
        $kecamatan = Kecamatan::firstOrCreate(['nama_kecamatan' => 'Coblong'], ['kode_kecamatan' => '32.73.06']);
        $kelurahan = Kelurahan::firstOrCreate(['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecamatan->id], ['kode_kelurahan' => '32.73.06.1001']);
        $kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create(['nama_kategori' => 'Jalan Raya / Trotoar', 'deskripsi' => 'Uji', 'bobot_prioritas' => 3]);

        $warga = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $lapDone = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Uji TC24-03 '.uniqid(),
            'deskripsi_kondisi' => 'Perbaikan jalan telah selesai.',
            'latitude' => -6.89200000,
            'longitude' => 107.61800000,
            'status' => 'selesai',
            'prioritas' => 'tinggi',
            'foto_bukti_sebelum' => 'laporan/sebelum/before.jpg',
            'foto_bukti_sesudah' => 'laporan/sesudah/after.jpg',
            'selesai_at' => now(),
        ]);

        UmpanBalik::create([
            'laporan_id' => $lapDone->id,
            'warga_id' => $warga->id,
            'skor_rating' => 5,
            'ulasan' => 'Penilaian pertama.',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $lapDone) {
            $browser->visualLogin($warga)
                ->step('TC24-03: Membuka laporan yang sudah dinilai untuk memastikan form tidak muncul')
                ->visit(route('warga.laporan.show', $lapDone->id))
                ->waitFor('@umpan-balik-readonly', 5)
                ->assertSee('Sudah Dinilai')
                ->assertMissing('@btn-submit-umpan-balik')
                ->step('Menguji POST bypass duplikat penilaian dari sesi browser');

            $postUrl = route('warga.laporan.umpan-balik', $lapDone->id);
            $status = $browser->script("
                return fetch('{$postUrl}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').content
                    },
                    body: JSON.stringify({ skor_rating: 4, ulasan: 'Duplikat' })
                }).then(r => r.status);
            ")[0] ?? 0;

            $this->assertTrue(in_array($status, [403, 422], true), "Expected 403/422 on duplicate rating, got {$status}");
            $browser->success('TC24-03 SELESAI: Penilaian duplikat ditolak dan data tidak ganda.');
        });

        $this->assertSame(1, UmpanBalik::where('laporan_id', $lapDone->id)->count());
    }
}
