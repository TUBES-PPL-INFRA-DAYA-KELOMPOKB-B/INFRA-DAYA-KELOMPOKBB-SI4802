<?php

namespace Tests\Browser;

use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Pengujian E2E Laravel Dusk PBI-25: Linimasa (Timeline) Status
 * Mencakup TC04-01, TC04-02, TC04-03, TC04-04, dan Skenario TS04-01.
 */
class PBI25_LinimasaStatusDuskTest extends DuskTestCase
{
    private array $createdUserIds = [];
    private array $createdLaporanIds = [];
    private ?Kecamatan $kecamatan = null;
    private ?Kelurahan $kelurahan = null;
    private ?KategoriInfrastruktur $kategori = null;
    private ?string $dummyProofPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kecamatan = Kecamatan::first() ?? Kecamatan::create([
            'kode_kecamatan' => '327399',
            'nama_kecamatan' => 'Coblong Test',
        ]);

        $this->kelurahan = Kelurahan::where('kecamatan_id', $this->kecamatan->id)->first() ?? Kelurahan::create([
            'kecamatan_id' => $this->kecamatan->id,
            'kode_kelurahan' => '32739901',
            'nama_kelurahan' => 'Dago Test',
        ]);

        $this->kategori = KategoriInfrastruktur::first() ?? KategoriInfrastruktur::create([
            'nama_kategori' => 'Jalan Raya / Trotoar',
            'deskripsi' => 'Jalan umum',
            'bobot_prioritas' => 3,
        ]);

        // Buat dummy image kecil untuk foto bukti perbaikan agar tampil valid di modal
        $dir = storage_path('app/public/laporan');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $fileName = 'laporan/pbi25_test_' . uniqid() . '.png';
        $fullPath = storage_path('app/public/' . $fileName);
        file_put_contents($fullPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->dummyProofPath = $fileName;
    }

    protected function tearDown(): void
    {
        if (! empty($this->createdLaporanIds)) {
            LaporanKerusakan::whereIn('id', $this->createdLaporanIds)->delete();
        }
        if (! empty($this->createdUserIds)) {
            User::whereIn('id', $this->createdUserIds)->delete();
        }
        if ($this->dummyProofPath && file_exists(storage_path('app/public/' . $this->dummyProofPath))) {
            @unlink(storage_path('app/public/' . $this->dummyProofPath));
        }

        parent::tearDown();
    }

    private function createTestActors(): array
    {
        $suffix = uniqid();
        $warga = User::factory()->create([
            'name' => "Warga Uji PBI25 {$suffix}",
            'email' => "warga.pbi25.{$suffix}@gmail.com",
            'role' => 'warga',
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'name' => "Admin Uji PBI25 {$suffix}",
            'email' => "admin.pbi25.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'admin',
            'is_active' => true,
        ]);
        $petugas = User::factory()->create([
            'name' => "Petugas Lapangan PBI25 {$suffix}",
            'email' => "petugas.pbi25.{$suffix}@dsdabm.bandung.go.id",
            'role' => 'petugas',
            'is_active' => true,
        ]);

        $this->createdUserIds = array_merge($this->createdUserIds, [$warga->id, $admin->id, $petugas->id]);

        return [$warga, $admin, $petugas];
    }

    /**
     * TC04-01: Data L1 (Menunggu Verifikasi).
     * Expected: Tahap "Menunggu Verifikasi" aktif beserta waktu pengajuan; tahap berikutnya belum aktif.
     */
    public function test_tc04_01_linimasa_menunggu_verifikasi(): void
    {
        [$warga] = $this->createTestActors();

        $l1 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-L1-' . strtoupper(uniqid()),
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Jalan Rusak L1 Dusk',
            'deskripsi_kondisi' => 'Pengujian L1 menunggu verifikasi.',
            'latitude' => -6.885,
            'longitude' => 107.613,
            'foto_bukti_sebelum' => $this->dummyProofPath,
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);
        $this->createdLaporanIds[] = $l1->id;

        $expectedTime = $l1->created_at->translatedFormat('d M Y, H:i') . ' WIB';

        $this->browse(function (Browser $browser) use ($warga, $l1, $expectedTime) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $l1->id))
                ->waitFor('@timeline-status-card')
                ->assertSee('Linimasa Status Penanganan')
                ->assertAttribute('@timeline-step-1', 'data-state', 'active')
                ->assertSeeIn('@timeline-step-1-state', 'Aktif')
                ->assertSeeIn('@timeline-step-1-time', $expectedTime)
                ->assertAttribute('@timeline-step-2', 'data-state', 'pending')
                ->assertSeeIn('@timeline-step-2-state', 'Menunggu')
                ->assertAttribute('@timeline-step-3', 'data-state', 'pending')
                ->assertSeeIn('@timeline-step-3-state', 'Menunggu');
        });
    }

    /**
     * TC04-02: Data L2 (Diproses & sudah memiliki disposisi petugas).
     * Expected: Tahap "Diproses" aktif dan menampilkan waktu disposisi, instruksi admin, serta petugas.
     */
    public function test_tc04_02_linimasa_diproses_dengan_disposisi(): void
    {
        [$warga, $admin, $petugas] = $this->createTestActors();

        $l2 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-L2-' . strtoupper(uniqid()),
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Drainase Mampet L2 Dusk',
            'deskripsi_kondisi' => 'Pengujian L2 sedang diproses.',
            'latitude' => -6.886,
            'longitude' => 107.614,
            'foto_bukti_sebelum' => $this->dummyProofPath,
            'status' => 'diproses',
            'prioritas' => 'tinggi',
        ]);
        $this->createdLaporanIds[] = $l2->id;

        $disposisi = DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DUSK/L2/' . strtoupper(uniqid()),
            'laporan_id' => $l2->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => now()->subHour()->setTime(9, 30),
            'tenggat_waktu' => now()->addDays(2)->toDateString(),
            'catatan_instruksi' => 'Lakukan pembersihan gorong-gorong segera.',
            'status_penugasan' => 'ditugaskan',
        ]);

        $disposisi->refresh();
        $disposisiTime = ($disposisi->tanggal_disposisi && $disposisi->tanggal_disposisi->format('H:i:s') !== '00:00:00')
            ? $disposisi->tanggal_disposisi
            : $disposisi->created_at;
        $expectedDisposisiTime = $disposisiTime->translatedFormat('d M Y, H:i') . ' WIB';

        $this->browse(function (Browser $browser) use ($warga, $l2, $petugas, $expectedDisposisiTime) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $l2->id))
                ->waitFor('@timeline-status-card')
                ->assertAttribute('@timeline-step-1', 'data-state', 'completed')
                ->assertAttribute('@timeline-step-2', 'data-state', 'active')
                ->assertSeeIn('@timeline-step-2-state', 'Aktif')
                ->assertSeeIn('@timeline-step-2-time', $expectedDisposisiTime)
                ->assertSee($petugas->name)
                ->assertSee('Lakukan pembersihan gorong-gorong segera.')
                ->assertAttribute('@timeline-step-3', 'data-state', 'pending');
        });
    }

    /**
     * TC04-03: Data L3 (Selesai & memiliki disposisi + hasil perbaikan).
     * Expected: Seluruh tahap selesai; menampilkan waktu selesai, catatan petugas, foto bukti, dan modal bukti penyelesaian.
     */
    public function test_tc04_03_linimasa_selesai_dan_modal_bukti(): void
    {
        [$warga, $admin, $petugas] = $this->createTestActors();

        $selesaiAt = now()->subMinutes(30);
        $l3 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-L3-' . strtoupper(uniqid()),
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Trotoar Selesai L3 Dusk',
            'deskripsi_kondisi' => 'Pengujian L3 selesai diperbaiki.',
            'latitude' => -6.887,
            'longitude' => 107.615,
            'foto_bukti_sebelum' => $this->dummyProofPath,
            'foto_bukti_sesudah' => $this->dummyProofPath,
            'catatan_perbaikan' => 'Perbaikan trotoar tuntas dan aman dilalui.',
            'status' => 'selesai',
            'prioritas' => 'sedang',
            'selesai_at' => $selesaiAt,
        ]);
        $this->createdLaporanIds[] = $l3->id;

        DisposisiPenugasan::create([
            'nomor_surat_tugas' => 'SPT/DUSK/L3/' . strtoupper(uniqid()),
            'laporan_id' => $l3->id,
            'admin_id' => $admin->id,
            'petugas_id' => $petugas->id,
            'tanggal_disposisi' => now()->subDay()->setTime(8, 0),
            'tenggat_waktu' => now()->toDateString(),
            'catatan_instruksi' => 'Perbaiki trotoar.',
            'foto_bukti_sesudah' => $this->dummyProofPath,
            'catatan_perbaikan' => 'Perbaikan trotoar tuntas dan aman dilalui.',
            'tanggal_selesai' => now()->toDateString(),
            'status_penugasan' => 'selesai',
        ]);

        $expectedSelesaiTime = $selesaiAt->translatedFormat('d M Y, H:i') . ' WIB';

        $this->browse(function (Browser $browser) use ($warga, $l3, $expectedSelesaiTime) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $l3->id))
                ->waitFor('@timeline-status-card')
                ->assertAttribute('@timeline-step-1', 'data-state', 'completed')
                ->assertAttribute('@timeline-step-2', 'data-state', 'completed')
                ->assertAttribute('@timeline-step-3', 'data-state', 'completed')
                ->assertSeeIn('@timeline-step-3-state', 'Selesai')
                ->assertSeeIn('@timeline-step-3-time', $expectedSelesaiTime)
                ->assertSee('Perbaikan trotoar tuntas dan aman dilalui.')
                ->assertVisible('@timeline-proof-thumbnail')
                ->tap(fn (Browser $b) => $b->script("document.querySelector('[dusk=\"btn-lihat-bukti-penyelesaian\"]')?.scrollIntoView({block: 'center'});"))
                ->pause(300)
                ->click('@btn-lihat-bukti-penyelesaian')
                ->waitFor('@modal-bukti-penyelesaian')
                ->assertVisible('@modal-proof-image')
                ->assertSeeIn('@modal-bukti-penyelesaian', 'Perbaikan trotoar tuntas dan aman dilalui.')
                ->tap(fn (Browser $b) => $b->script("document.querySelector('[dusk=\"btn-tutup-modal-bukti\"]')?.scrollIntoView({block: 'center'});"))
                ->pause(300)
                ->click('@btn-tutup-modal-bukti');
        });
    }

    /**
     * TC04-04: Data L4 (Ditolak dengan alasan "Lokasi berada di luar wilayah Kota Bandung").
     * Expected: Tahap 2 tidak dilalui (skipped), tahap akhir berwarna merah dan menampilkan alasan penolakan.
     */
    public function test_tc04_04_linimasa_ditolak_dengan_alasan(): void
    {
        [$warga, $admin] = $this->createTestActors();

        $l4 = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-L4-' . strtoupper(uniqid()),
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Laporan Ditolak L4 Dusk',
            'deskripsi_kondisi' => 'Pengujian L4 ditolak.',
            'latitude' => -6.888,
            'longitude' => 107.616,
            'foto_bukti_sebelum' => $this->dummyProofPath,
            'status' => 'ditolak',
            'prioritas' => 'rendah',
            'alasan_penolakan' => 'Lokasi berada di luar wilayah Kota Bandung',
        ]);
        $this->createdLaporanIds[] = $l4->id;

        RiwayatStatus::create([
            'laporan_id' => $l4->id,
            'user_id' => $admin->id,
            'status' => 'ditolak',
            'keterangan' => 'Lokasi berada di luar wilayah Kota Bandung',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $l4) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $l4->id))
                ->waitFor('@timeline-status-card')
                ->assertAttribute('@timeline-step-1', 'data-state', 'completed')
                ->assertAttribute('@timeline-step-2', 'data-state', 'skipped')
                ->assertSeeIn('@timeline-step-2-state', 'Tidak Dilalui')
                ->assertAttribute('@timeline-step-3', 'data-state', 'rejected')
                ->assertSeeIn('@timeline-step-3-state', 'Ditolak')
                ->assertSeeIn('@timeline-rejection-reason', 'Lokasi berada di luar wilayah Kota Bandung');
        });
    }

    /**
     * TS04-01: Pembaruan status oleh Admin/Petugas langsung tercermin setelah reload + 404 untuk ID tidak valid.
     */
    public function test_ts04_01_perubahan_status_tercermin_setelah_reload_dan_404(): void
    {
        [$warga, $admin, $petugas] = $this->createTestActors();

        $laporan = LaporanKerusakan::create([
            'nomor_tiket' => 'INFRA-DUSK-TS04-' . strtoupper(uniqid()),
            'warga_id' => $warga->id,
            'kelurahan_id' => $this->kelurahan->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Uji Reload Status TS04-01',
            'deskripsi_kondisi' => 'Pengujian reload setelah perubahan status.',
            'latitude' => -6.889,
            'longitude' => 107.617,
            'foto_bukti_sebelum' => $this->dummyProofPath,
            'status' => 'menunggu_verifikasi',
            'prioritas' => 'sedang',
        ]);
        $this->createdLaporanIds[] = $laporan->id;

        $this->browse(function (Browser $browser) use ($warga, $admin, $petugas, $laporan) {
            $browser->loginAs($warga)
                ->visit(route('warga.laporan.show', $laporan->id))
                ->waitFor('@timeline-status-card')
                ->assertAttribute('@timeline-step-1', 'data-state', 'active')
                ->assertAttribute('@timeline-step-2', 'data-state', 'pending');

            // Simulasikan Admin menyetujui & menerbitkan disposisi petugas
            $laporan->update(['status' => 'diproses']);
            DisposisiPenugasan::create([
                'nomor_surat_tugas' => 'SPT/DUSK/TS04/' . strtoupper(uniqid()),
                'laporan_id' => $laporan->id,
                'admin_id' => $admin->id,
                'petugas_id' => $petugas->id,
                'tanggal_disposisi' => now(),
                'tenggat_waktu' => now()->addDays(2)->toDateString(),
                'catatan_instruksi' => 'Segera tindak lanjuti di lokasi.',
                'status_penugasan' => 'ditugaskan',
            ]);

            // Reload halaman
            $browser->refresh()
                ->waitFor('@timeline-status-card')
                ->assertAttribute('@timeline-step-1', 'data-state', 'completed')
                ->assertAttribute('@timeline-step-2', 'data-state', 'active')
                ->assertSee($petugas->name)
                ->assertSee('Segera tindak lanjuti di lokasi.');

            // Uji ID laporan tidak valid / tidak ditemukan -> tampil 404
            $browser->visit('/warga/laporan/99999999')
                ->assertSee('404');
        });
    }
}
