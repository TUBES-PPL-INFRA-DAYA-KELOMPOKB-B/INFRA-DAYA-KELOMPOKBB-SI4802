<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class KategoriService
{
    /**
     * Mengambil daftar kategori dengan pencarian, filter tingkat keparahan, dan paginasi (PBI-12).
     */
    public function getPaginatedKategori(?string $search = null, ?string $keparahan = null, int $perPage = 10): LengthAwarePaginator
    {
        return KategoriInfrastruktur::query()
            ->withCount('laporan')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_kategori', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($keparahan && strtolower($keparahan) !== 'semua', function ($query) use ($keparahan) {
                $keparahanLower = strtolower($keparahan);
                $query->where(function ($q) use ($keparahanLower) {
                    $q->where('tingkat_keparahan_default', $keparahanLower);
                    $bobot = KategoriInfrastruktur::getBobotFromTingkat($keparahanLower);
                    if ($bobot) {
                        $q->orWhere('bobot_prioritas', $bobot);
                    }
                });
            })
            ->orderByDesc('bobot_prioritas')
            ->orderBy('nama_kategori')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil semua kategori aktif untuk dropdown formulir laporan warga.
     */
    public function getAllKategori(): Collection
    {
        return KategoriInfrastruktur::orderBy('nama_kategori')->get();
    }

    public function findKategori(int $id): KategoriInfrastruktur
    {
        return KategoriInfrastruktur::findOrFail($id);
    }

    public function createKategori(array $data): KategoriInfrastruktur
    {
        if (isset($data['tingkat_keparahan_default'])) {
            $data['bobot_prioritas'] = KategoriInfrastruktur::getBobotFromTingkat($data['tingkat_keparahan_default']);
        } elseif (isset($data['bobot_prioritas']) && ! isset($data['tingkat_keparahan_default'])) {
            $data['tingkat_keparahan_default'] = KategoriInfrastruktur::getTingkatFromBobot((int) $data['bobot_prioritas']);
        }

        return DB::transaction(function () use ($data): KategoriInfrastruktur {
            $kategori = KategoriInfrastruktur::create($data);

            // PBI-33 (KF-33.3): Setiap kategori baru otomatis memperoleh pasangan target SLA default sistem
            SlaStandar::firstOrCreate(
                ['kategori_id' => $kategori->id],
                [
                    'target_respon_jam' => SlaStandar::DEFAULT_TARGET_RESPON_JAM,
                    'target_selesai_jam' => SlaStandar::DEFAULT_TARGET_SELESAI_JAM,
                ]
            );

            return $kategori;
        });
    }

    public function updateKategori(int $id, array $data): KategoriInfrastruktur
    {
        $kategori = KategoriInfrastruktur::findOrFail($id);

        if (isset($data['tingkat_keparahan_default'])) {
            $data['bobot_prioritas'] = KategoriInfrastruktur::getBobotFromTingkat($data['tingkat_keparahan_default']);
        } elseif (isset($data['bobot_prioritas']) && ! isset($data['tingkat_keparahan_default'])) {
            $data['tingkat_keparahan_default'] = KategoriInfrastruktur::getTingkatFromBobot((int) $data['bobot_prioritas']);
        }

        $kategori->update($data);

        return $kategori;
    }

    public function deleteKategori(int $id): bool
    {
        $kategori = KategoriInfrastruktur::findOrFail($id);

        if ($kategori->laporan()->exists()) {
            throw new \DomainException('Kategori tidak dapat dihapus karena masih digunakan oleh laporan kerusakan.');
        }

        return (bool) $kategori->delete();
    }
}
