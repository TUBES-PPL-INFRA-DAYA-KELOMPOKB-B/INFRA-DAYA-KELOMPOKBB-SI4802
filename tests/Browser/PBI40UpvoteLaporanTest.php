<?php

namespace Tests\Browser;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian End-to-End (E2E) Laravel Dusk untuk PBI-40: Fitur Upvote Laporan Warga.
 */
class PBI40UpvoteLaporanTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function createSetupData(): array
    {
        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => 'BDG-D40',
            'nama_kecamatan' => 'Coblong',
        ]);

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $kecamatan->id,
            'kode_kelurahan' => 'BDG-D40-01',
            'nama_kelurahan' => 'Dago',
        ]);

        $kategori = KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Kerusakan jalan kota',
            'bobot_prioritas' => 3,
        ]);

        $pelapor = User::factory()->create([
            'name' => 'Warga Pelapor A',
            'email' => 'pelapor.a.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $wargaPendukung = User::factory()->create([
            'name' => 'Warga Pendukung B',
            'email' => 'pendukung.b.'.uniqid().'@test.com',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-'.now()->format('Ymd').'-4001',
            'warga_id' => $pelapor->id,
            'kelurahan_id' => $kelurahan->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Trotoar Rusak Depan Taman Dago',
            'deskripsi_kondisi' => 'Paving block trotoar terangkat dan membahayakan pejalan kaki.',
            'latitude' => -6.8891,
            'longitude' => 107.6142,
            'foto_bukti_sebelum' => 'laporan/sebelum/sample_dusk.jpg',
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);

        return compact('pelapor', 'wargaPendukung', 'laporan');
    }

    /**
     * Skenario 1: Warga login -> buka daftar laporan -> lihat jumlah upvote -> buka detail -> upvote -> status berubah -> tidak bisa upvote ulang -> batalkan upvote.
     */
    public function test_warga_can_view_upvote_prevent_duplicate_and_cancel_upvote(): void
    {
        $data = $this->createSetupData();
        $id = $data['laporan']->id;

        $this->browse(function (Browser $browser) use ($data, $id) {
            // 1. Warga login dan membuka halaman daftar laporan
            $browser->loginAs($data['wargaPendukung'])
                ->visit(route('laporan.publik.index'))
                ->assertSee('Daftar Laporan Kerusakan Infrastruktur')
                ->assertSee($data['laporan']->judul)
                ->assertSeeIn("@upvote-count-{$id}", '0')
                // 2. Membuka halaman detail laporan
                ->click("@btn-detail-laporan-{$id}")
                ->waitForLocation("/laporan/{$id}")
                ->assertSee('Dukungan Warga (Upvote)')
                ->assertSeeIn("@upvote-count-{$id}", '0')
                ->assertSeeIn("@btn-upvote-{$id}", 'Upvote')
                // 3. Menekan tombol upvote -> jumlah bertambah jadi 1, status tombol berubah, feedback sukses tampil
                ->press("@btn-upvote-{$id}")
                ->waitForText('Upvote berhasil diberikan')
                ->assertSeeIn("@upvote-count-{$id}", '1')
                ->assertSeeIn("@btn-upvote-{$id}", 'Sudah Di-upvote')
                ->assertDisabled("@btn-upvote-{$id}")
                ->assertVisible("@btn-cancel-upvote-{$id}")
                // 4. Reload halaman untuk memastikan status upvote & pencegahan upvote berulang persisten
                ->refresh()
                ->assertSeeIn("@upvote-count-{$id}", '1')
                ->assertSeeIn("@btn-upvote-{$id}", 'Sudah Di-upvote')
                ->assertDisabled("@btn-upvote-{$id}")
                // 5. Menguji pembatalan upvote -> jumlah berkurang kembali ke 0 dan tombol kembali ke status Upvote
                ->press("@btn-cancel-upvote-{$id}")
                ->waitForText('Upvote pada laporan berhasil dibatalkan')
                ->assertSeeIn("@upvote-count-{$id}", '0')
                ->assertSeeIn("@btn-upvote-{$id}", 'Upvote')
                ->assertEnabled("@btn-upvote-{$id}");
        });
    }

    /**
     * Skenario 2: Pengguna belum login membuka daftar/detail dan menekan tombol upvote -> diminta login.
     */
    public function test_guest_clicking_upvote_is_prompted_to_login(): void
    {
        $data = $this->createSetupData();
        $id = $data['laporan']->id;

        $this->browse(function (Browser $browser) use ($data, $id) {
            $browser->logout()
                ->visit(route('laporan.publik.index'))
                ->assertSee($data['laporan']->judul)
                ->assertSeeIn("@upvote-count-{$id}", '0')
                ->press("@btn-upvote-{$id}")
                ->waitFor("@upvote-feedback-{$id}")
                ->assertSeeIn("@upvote-feedback-{$id}", 'Silakan masuk (login) sebagai warga terlebih dahulu untuk memberikan upvote.')
                ->assertPresent("@link-login-upvote-{$id}")
                ->assertSeeIn("@upvote-count-{$id}", '0')
                ->click("@link-login-upvote-{$id}")
                ->waitForLocation('/login')
                ->assertSee('Masuk ke Portal INFRA-DAYA');
        });
    }

    /**
     * Skenario 3: Feedback gagal tampil sesuai kondisi ketika laporan ditutup saat pengguna mencoba upvote.
     */
    public function test_failure_feedback_displayed_when_upvote_rejected_by_server(): void
    {
        $data = $this->createSetupData();
        $id = $data['laporan']->id;

        $this->browse(function (Browser $browser) use ($data, $id) {
            $browser->loginAs($data['wargaPendukung'])
                ->visit(route('laporan.publik.show', $id))
                ->assertSeeIn("@upvote-count-{$id}", '0');

            // Simulasikan status laporan berubah menjadi selesai di backend sebelum klik upvote
            $data['laporan']->update(['status' => 'selesai', 'selesai_at' => now()]);

            $browser->press("@btn-upvote-{$id}")
                ->waitForText('Upvote hanya tersedia untuk laporan dengan status Menunggu Verifikasi atau Diproses.')
                ->assertSeeIn("@upvote-feedback-{$id}", 'Upvote hanya tersedia untuk laporan dengan status Menunggu Verifikasi atau Diproses.')
                ->assertSeeIn("@upvote-count-{$id}", '0');
        });
    }
}
