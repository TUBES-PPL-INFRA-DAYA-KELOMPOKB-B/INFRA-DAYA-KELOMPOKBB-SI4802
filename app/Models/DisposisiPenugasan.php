<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DisposisiPenugasan extends Model
{
    use HasFactory;

    protected $table = 'disposisi_penugasan';

    protected $fillable = [
        'nomor_surat_tugas',
        'laporan_id',
        'admin_id',
        'petugas_id',
        'tanggal_disposisi',
        'tenggat_waktu',
        'catatan_instruksi',
        'foto_bukti_sesudah',
        'catatan_perbaikan',
        'tanggal_selesai',
        'status_penugasan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_disposisi' => 'datetime',
            'tenggat_waktu' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function hasilPerbaikan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(HasilPerbaikan::class, 'disposisi_id');
    }

    public function isDitugaskan(): bool
    {
        return $this->status_penugasan === 'ditugaskan';
    }

    public function isDiterima(): bool
    {
        return $this->status_penugasan === 'diterima';
    }

    /**
     * Mengembalikan timestamp disposisi yang efektif beserta penanda apakah jam tersedia.
     *
     * @return array{timestamp: ?CarbonInterface, has_time: bool}
     */
    public function effectiveDisposisiTimestamp(): array
    {
        $disposisiAt = $this->tanggal_disposisi;
        $hasTime = $disposisiAt !== null && $disposisiAt->format('H:i:s') !== '00:00:00';

        // Jika kolom tanggal_disposisi bertipe DATE (00:00:00), gunakan created_at pada tanggal yang sama
        if ($disposisiAt && ! $hasTime && $this->created_at && $this->created_at->toDateString() === $disposisiAt->toDateString()) {
            $disposisiAt = $this->created_at;
            $hasTime = true;
        }

        return [
            'timestamp' => $disposisiAt,
            'has_time' => $hasTime,
        ];
    }

    /**
     * Ringkasan metadata disposisi untuk tahap linimasa.
     *
     * @return array<string, mixed>
     */
    public function timelineMeta(): array
    {
        return [
            'petugas_name' => $this->petugas?->name,
            'catatan_instruksi' => $this->catatan_instruksi,
            'nomor_surat_tugas' => $this->nomor_surat_tugas,
            'status_penugasan' => $this->status_penugasan,
        ];
    }

    public function isSedangDikerjakan(): bool
    {
        return in_array($this->status_penugasan, ['sedang_dikerjakan', 'dalam_pengerjaan'], true);
    }

    public function isSelesai(): bool
    {
        return $this->status_penugasan === 'selesai';
    }

    public function canBeAccepted(): bool
    {
        return $this->status_penugasan === 'ditugaskan';
    }

    public function canBeStarted(): bool
    {
        return in_array($this->status_penugasan, ['ditugaskan', 'diterima'], true);
    }

    public function canBeCompleted(): bool
    {
        return in_array($this->status_penugasan, ['ditugaskan', 'diterima', 'sedang_dikerjakan', 'dalam_pengerjaan'], true);
    }

    public function isOverdue(): bool
    {
        if (! $this->tenggat_waktu) {
            return false;
        }

        return $this->status_penugasan !== 'selesai' && $this->tenggat_waktu->isPast() && ! $this->tenggat_waktu->isToday();
    }

    public function sisaHari(): int
    {
        if (! $this->tenggat_waktu) {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($this->tenggat_waktu->startOfDay(), false);
    }
}
