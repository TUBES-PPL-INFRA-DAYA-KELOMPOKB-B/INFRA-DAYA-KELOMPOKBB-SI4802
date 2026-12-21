<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KategoriInfrastruktur extends Model
{
    use HasFactory;

    // Berfungsi untuk menentukan nama tabel di database yaitu kategori_infrastruktur (PBI-10, PBI-11, PBI-31 s/d PBI-33)
    protected $table = 'kategori_infrastruktur';

    // Berfungsi sebagai daftar pemetaan tingkat keparahan default ke angka bobot prioritas 1-4 (PBI-11)
    public const TINGKAT_KEPARAHAN = [
        'rendah' => 1,
        'sedang' => 2,
        'tinggi' => 3,
        'kritis' => 4,
    ];

    // Berfungsi untuk menentukan kolom kategori yang boleh diisi secara massal (PBI-10 & PBI-11)
    protected $fillable = [
        'nama_kategori',
        'deskripsi',
        'tingkat_keparahan_default',
        'bobot_prioritas',
    ];

    // Berfungsi untuk memastikan kolom bobot_prioritas otomatis bertipe integer
    protected function casts(): array
    {
        return [
            'bobot_prioritas' => 'integer',
        ];
    }

    // Berfungsi untuk menyinkronkan bobot prioritas dan tingkat keparahan default secara otomatis sebelum data disimpan (PBI-10 & PBI-11)
    protected static function booted(): void
    {
        static::saving(fn (KategoriInfrastruktur $kategori) => $kategori->syncPrioritasDenganKeparahan());
    }

    // Berfungsi untuk menyinkronkan nilai bobot_prioritas dan tingkat_keparahan_default pada instance kategori ini (PBI-11)
    public function syncPrioritasDenganKeparahan(): void
    {
        if ($this->tingkat_keparahan_default) {
            $this->bobot_prioritas = self::getBobotFromTingkat($this->tingkat_keparahan_default);
        } elseif ($this->bobot_prioritas) {
            $this->tingkat_keparahan_default = self::getTingkatFromBobot($this->bobot_prioritas);
        }
    }

    // Berfungsi untuk mengonversi teks tingkat keparahan (rendah/sedang/tinggi/kritis) menjadi angka bobot 1-4 (PBI-11)
    public static function getBobotFromTingkat(?string $tingkat): int
    {
        return self::TINGKAT_KEPARAHAN[strtolower((string) $tingkat)] ?? 2;
    }

    // Berfungsi untuk mengonversi angka bobot 1-4 menjadi teks tingkat keparahan default (PBI-11)
    public static function getTingkatFromBobot(?int $bobot): string
    {
        return match ($bobot) {
            1 => 'rendah',
            2 => 'sedang',
            3 => 'tinggi',
            4 => 'kritis',
            default => 'sedang',
        };
    }

    /**
     * Label representasi teks tingkat keparahan default.
     */
    // Berfungsi untuk mengambil label tampilan tingkat keparahan dengan huruf kapital di awal (PBI-11)
    public function getTingkatKeparahanLabelAttribute(): string
    {
        $tingkat = $this->tingkat_keparahan_default ?? self::getTingkatFromBobot($this->bobot_prioritas);

        return match (strtolower((string) $tingkat)) {
            'rendah' => 'Rendah',
            'sedang' => 'Sedang',
            'tinggi' => 'Tinggi',
            'kritis' => 'Kritis',
            default => ucfirst((string) $tingkat),
        };
    }

    /**
     * Label representasi teks bobot prioritas.
     */
    // Berfungsi untuk mengambil label tampilan prioritas dari bobot_prioritas (PBI-11)
    public function getPrioritasLabelAttribute(): string
    {
        return match ($this->bobot_prioritas) {
            1 => 'Rendah',
            2 => 'Sedang',
            3 => 'Tinggi',
            4 => 'Kritis',
            default => 'Sedang',
        };
    }

    /**
     * Relasi ke seluruh laporan dalam kategori ini.
     */
    // Berfungsi untuk menghubungkan satu kategori dengan banyak laporan kerusakan (PBI-10 & PBI-12)
    public function laporan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'kategori_id');
    }

    /**
     * Relasi 1:1 ke standar target waktu SLA kategori ini (PRD Bagian 8).
     */
    // Berfungsi untuk menghubungkan satu kategori dengan satu data standar target waktu SLA-nya (PBI-33)
    public function slaStandar(): HasOne
    {
        return $this->hasOne(SlaStandar::class, 'kategori_id');
    }
}
