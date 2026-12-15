<?php

namespace App\Models;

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
            'skor_prioritas' => 'float',
            'skor_prioritas_rincian' => 'array',
            'skor_prioritas_updated_at' => 'datetime',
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

    public function upvotes(): HasMany
    {
        return $this->hasMany(Upvote::class, 'laporan_id');
    }

    /**
     * Memeriksa apakah warga tertentu sudah memberikan upvote pada laporan ini (PBI-40).
     */
    public function isUpvotedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (isset($this->attributes['user_has_upvoted'])) {
            return (bool) $this->attributes['user_has_upvoted'];
        }

        if ($this->relationLoaded('upvotes')) {
            return $this->upvotes->contains('warga_id', $user->id);
        }

        return $this->upvotes()->where('warga_id', $user->id)->exists();
    }

    /**
     * Memeriksa apakah status laporan saat ini diizinkan menerima upvote (PBI-40).
     */
    public function canReceiveUpvote(): bool
    {
        $allowedStatuses = config('infradaya.upvote.allowed_statuses', ['menunggu_verifikasi', 'diproses']);

        return in_array($this->status, $allowedStatuses, true);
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
     * Memeriksa apakah laporan memiliki skor prioritas valid (PBI-42).
     */
    public function hasValidSkorPrioritas(): bool
    {
        return $this->skor_prioritas_status === 'valid' && $this->skor_prioritas !== null;
    }

    /**
     * Label status skor prioritas yang mudah dipahami Admin (AC-42-06).
     */
    public function getSkorPrioritasStatusLabelAttribute(): string
    {
        return match ($this->skor_prioritas_status) {
            'valid' => 'Skor Tersedia',
            'konfigurasi_belum_lengkap' => 'Konfigurasi Bobot Belum Lengkap',
            'data_tidak_lengkap' => 'Data Faktor Tidak Lengkap',
            'gagal_hitung' => 'Gagal Menghitung Skor',
            default => 'Skor Belum Dihitung',
        };
    }
}
