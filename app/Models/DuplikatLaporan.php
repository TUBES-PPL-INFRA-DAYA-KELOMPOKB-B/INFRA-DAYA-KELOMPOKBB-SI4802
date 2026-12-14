<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DuplikatLaporan extends Model
{
    use HasFactory;

    protected $table = 'duplikat_laporan';

    protected $fillable = [
        'laporan_id',
        'kandidat_laporan_id',
        'nilai_kemiripan',
        'jarak_meter',
        'alasan_indikasi',
        'status_peninjauan',
        'ditinjau_oleh',
        'ditinjau_at',
        'catatan_peninjauan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_kemiripan' => 'float',
            'jarak_meter' => 'float',
            'ditinjau_at' => 'datetime',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id');
    }

    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'kandidat_laporan_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
