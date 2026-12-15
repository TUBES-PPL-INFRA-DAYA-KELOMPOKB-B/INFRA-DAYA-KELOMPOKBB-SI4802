<?php

namespace Tests\Browser\Concerns;

use App\Models\KategoriInfrastruktur;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Models\User;
use Laravel\Dusk\Browser;

trait PetaPublikHelpers
{
    protected function lihat(Browser $b): Browser
    {
        return $b->pause((int) env('DUSK_SLOW_MS', 600));
    }

    /**
     * Siapkan data dasar deterministik (2 kategori, 2 kecamatan/kelurahan,
     * 3 laporan valid berkoordinat Bandung dengan status berbeda).
     */
    protected function seedDasar(string $prefix = 'PBI22-PETA'): array
    {
        $warga = User::factory()->create([
            'name' => 'Pelapor Rahasia '.$prefix,
            'email' => 'rahasia.'.uniqid().'@test.local',
            'phone' => '081999888777',
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kecA = Kecamatan::firstOrCreate(
            ['nama_kecamatan' => 'Coblong'],
            ['kode_kecamatan' => '32.73.06']
        );
        $kelA = Kelurahan::firstOrCreate(
            ['nama_kelurahan' => 'Dago', 'kecamatan_id' => $kecA->id],
            ['kode_kelurahan' => '32.73.06.1001']
        );

        $kecB = Kecamatan::firstOrCreate(
            ['nama_kecamatan' => 'Sumur Bandung'],
            ['kode_kecamatan' => '32.73.07']
        );
        $kelB = Kelurahan::firstOrCreate(
            ['nama_kelurahan' => 'Braga', 'kecamatan_id' => $kecB->id],
            ['kode_kelurahan' => '32.73.07.1001']
        );

        $katA = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Jalan Raya / Trotoar'],
            ['deskripsi' => 'Kerusakan jalan dan trotoar', 'bobot_prioritas' => 3]
        );
        $katB = KategoriInfrastruktur::firstOrCreate(
            ['nama_kategori' => 'Penerangan Jalan Umum (PJU)'],
            ['deskripsi' => 'Lampu jalan mati', 'bobot_prioritas' => 2]
        );

        $lapMenunggu = LaporanKerusakan::factory()->menunggu()->create([
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelA->id,
            'kategori_id' => $katA->id,
            'judul' => "{$prefix} Menunggu {$katA->id}",
            'latitude' => -6.89148000,
            'longitude' => 107.61065900,
        ]);

        $lapDiproses = LaporanKerusakan::factory()->diproses()->create([
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelA->id,
            'kategori_id' => $katB->id,
            'judul' => "{$prefix} Diproses {$katB->id}",
            'latitude' => -6.89500000,
            'longitude' => 107.61300000,
        ]);

        $lapSelesai = LaporanKerusakan::factory()->selesai()->create([
            'warga_id' => $warga->id,
            'kelurahan_id' => $kelB->id,
            'kategori_id' => $katA->id,
            'judul' => "{$prefix} Selesai Target",
            'latitude' => -6.91750000,
            'longitude' => 107.60900000,
        ]);

        return compact('warga', 'kecA', 'kelA', 'kecB', 'kelB', 'katA', 'katB', 'lapMenunggu', 'lapDiproses', 'lapSelesai');
    }

    protected function bukaPetaPublik(Browser $browser): void
    {
        $browser->logout()
            ->resize(1400, 1000)
            ->visit(route('peta.publik'))
            ->waitFor('#leafletPublicMap', 10)
            ->waitFor('@marker-count', 10);

        $this->tungguTitikDiperbarui($browser);
    }

    protected function tungguTitikDiperbarui(Browser $browser, ?int $expectedCount = null): void
    {
        $browser->waitUsing(10, 150, function () use ($browser, $expectedCount) {
            $loadingHidden = $browser->script("const el = document.getElementById('loading_indicator'); return el ? el.classList.contains('hidden') : true;")[0] ?? false;
            if (! $loadingHidden) {
                return false;
            }

            $text = $browser->text('@marker-count');
            if (! str_contains($text, 'Menampilkan')) {
                return false;
            }

            if ($expectedCount !== null) {
                return str_contains($text, "Menampilkan {$expectedCount} titik");
            }

            return true;
        }, 'Menunggu pembaruan titik marker pada peta publik');
    }

    protected function bacaJumlahTitik(Browser $browser): int
    {
        $text = $browser->text('@marker-count');
        preg_match('/Menampilkan\s+(\d+)\s+titik/', $text, $matches);

        return isset($matches[1]) ? (int) $matches[1] : -1;
    }

    protected function hitungMarker(Browser $browser, ?string $status = null): int
    {
        if ($status === null) {
            return (int) ($browser->script("return document.querySelectorAll('#leafletPublicMap .custom-leaflet-marker').length;")[0] ?? 0);
        }

        return (int) ($browser->script("return document.querySelectorAll('#leafletPublicMap [data-status=\"{$status}\"]').length;")[0] ?? 0);
    }
}
