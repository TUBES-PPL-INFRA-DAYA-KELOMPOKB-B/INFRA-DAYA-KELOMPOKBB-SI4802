<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SlaStandarService
{
    /**
     * PBI-33 (KF-33.1, KF-33.3): Ambil seluruh kategori beserta standar target waktu SLA.
     * Kategori baru yang belum memiliki baris di sla_standar otomatis diberi nilai default sistem.
     */
    // Berfungsi untuk mengambil semua kategori beserta standar target SLA-nya (otomatis isi default jika belum ada) (PBI-33)
    public function getStandarList(): Collection
    {
        $kategoris = KategoriInfrastruktur::with('slaStandar.updater')
            ->orderBy('nama_kategori')
            ->get();

        $createdMissing = false;
        foreach ($kategoris as $kategori) {
            if (! $kategori->slaStandar) {
                SlaStandar::firstOrCreate(
                    ['kategori_id' => $kategori->id],
                    [
                        'target_respon_jam' => SlaStandar::DEFAULT_TARGET_RESPON_JAM,
                        'target_selesai_jam' => SlaStandar::DEFAULT_TARGET_SELESAI_JAM,
                    ]
                );
                $createdMissing = true;
            }
        }

        if ($createdMissing) {
            return KategoriInfrastruktur::with('slaStandar.updater')
                ->orderBy('nama_kategori')
                ->get();
        }

        return $kategoris;
    }

    /**
     * PBI-33 (KF-33.2, KF-33.4): Perbarui standar target waktu SLA per kategori dan catat pengubah.
     *
     * @param  array<int|string, array{target_respon_jam: int|string, target_selesai_jam: int|string}>  $standarItems
     */
    // Berfungsi untuk memperbarui target waktu respon dan selesai SLA secara batch dalam transaksi database (PBI-33)
    public function updateStandarBatch(array $standarItems, int $adminId): int
    {
        return DB::transaction(function () use ($standarItems, $adminId): int {
            $updatedCount = 0;

            foreach ($standarItems as $kategoriId => $values) {
                if ($this->updateSingleStandar((int) $kategoriId, $values, $adminId)) {
                    $updatedCount++;
                }
            }

            return $updatedCount;
        });
    }

    /**
     * @param  array{target_respon_jam: int|string, target_selesai_jam: int|string}  $values
     */
    // Berfungsi untuk memperbarui standar SLA satu kategori jika nilai targetnya berubah (PBI-33)
    protected function updateSingleStandar(int $kategoriId, array $values, int $adminId): bool
    {
        if ($kategoriId <= 0) {
            return false;
        }

        $standar = SlaStandar::firstOrNew(['kategori_id' => $kategoriId]);

        return $standar->applyTargetsIfChanged(
            (int) $values['target_respon_jam'],
            (int) $values['target_selesai_jam'],
            $adminId
        );
    }
}

