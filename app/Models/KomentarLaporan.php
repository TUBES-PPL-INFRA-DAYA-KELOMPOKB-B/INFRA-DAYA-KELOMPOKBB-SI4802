<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomentarLaporan extends Model
{
    use HasFactory;

    protected $table = 'komentar_laporan';

    protected $fillable = [
        'laporan_id',
        'user_id',
        'isi_komentar',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Mengembalikan label peran pengirim yang ramah pengguna.
     */
    public function getRoleLabelAttribute(): string
    {
        $role = $this->user?->role;

        return match ($role) {
            'warga' => 'Warga Pelapor',
            'admin' => 'Admin DSDABM',
            'petugas' => 'Petugas Lapangan',
            'pimpinan' => 'Pimpinan',
            default => 'Pengguna',
        };
    }
}

