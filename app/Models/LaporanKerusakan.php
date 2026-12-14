<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LaporanKerusakan extends Model
{
    use HasFactory;

    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'nomor_tiket',
        'warga_id',
        'kelurahan_id',
        'kategori_id',
        'judul',
        'deskripsi_kondisi',
        'latitude',
        'longitude',
        'foto_bukti_sebelum',
        'foto_bukti_sesudah',
        'status',
        'prioritas',
        'alasan_penolakan',
        'alasan_pembatalan',
        'catatan_perbaikan',
        'selesai_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'selesai_at' => 'datetime',
        ];
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warga_id');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class, 'kelurahan_id');
    }

    public function kecamatan(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(
            Kecamatan::class,
            Kelurahan::class,
            'id',
            'id',
            'kelurahan_id',
            'kecamatan_id'
        );
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriInfrastruktur::class, 'kategori_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'laporan_id')
            ->orderBy('created_at', 'desc');
    }

    public function disposisi(): HasOne
    {
        return $this->hasOne(DisposisiPenugasan::class, 'laporan_id');
    }

    public function umpanBalik(): HasOne
    {
        return $this->hasOne(UmpanBalik::class, 'laporan_id');
    }

    public function komentar(): HasMany
    {
        return $this->hasMany(Komentar::class, 'laporan_id')
            ->orderBy('created_at', 'asc');
    }

    public function komentarLaporan(): HasMany
    {
        return $this->hasMany(KomentarLaporan::class, 'laporan_id');
    }

    /**
     * Cek apakah laporan masih dapat diubah atau dibatalkan oleh warga.
     */
    public function canBeModifiedByWarga(): bool
    {
        return $this->status === 'menunggu_verifikasi';
    }

    public function canBeCancelledByWarga(): bool
    {
        return $this->status === 'menunggu_verifikasi';
    }

    public function ensurePendingVerification(string $actionVerb): void
    {
        if ($this->status !== 'menunggu_verifikasi') {
            throw new \InvalidArgumentException("Hanya laporan dengan status Menunggu Verifikasi yang dapat {$actionVerb}.");
        }
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['selesai', 'ditolak'], true);
    }

    public function hasDisposisi(): bool
    {
        return $this->disposisi !== null;
    }

    public function scopeSiapDisposisi($query)
    {
        return $query->where('status', 'diproses')
            ->doesntHave('disposisi');
    }

    /**
     * Mengambil waktu penolakan terbaru dari koleksi riwayatStatus yang sudah dimuat.
     */
    public function latestRejectionAt(): ?CarbonInterface
    {
        $riwayat = $this->riwayatStatus
            ->where('status', 'ditolak')
            ->sortByDesc('created_at')
            ->first();

        return $riwayat?->created_at;
    }

    /**
     * Mengambil detail penyelesaian perbaikan dari laporan atau fallback disposisi.
     *
     * @return array{timestamp: ?CarbonInterface, has_time: bool, catatan: ?string, foto: ?string}
     */
    public function completionDetails(): array
    {
        $disposisi = $this->disposisi;

        return [
            'timestamp' => $this->selesai_at ?? $disposisi?->tanggal_selesai,
            'has_time' => $this->selesai_at !== null,
            'catatan' => $this->catatan_perbaikan ?: $disposisi?->catatan_perbaikan,
            'foto' => $this->foto_bukti_sesudah ?: $disposisi?->foto_bukti_sesudah,
        ];
    }
}
