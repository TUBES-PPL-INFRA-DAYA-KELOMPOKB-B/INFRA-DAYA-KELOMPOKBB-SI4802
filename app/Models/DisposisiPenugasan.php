<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DisposisiPenugasan extends Model
{
    use HasFactory;

    protected $table = 'disposisi_penugasan';

    private const ATRIBUT_DISPOSISI = [
        'nomor_surat_tugas',
        'laporan_id',
        'admin_id',
        'petugas_id',
        'tanggal_disposisi',
        'tenggat_waktu',
        'catatan_instruksi',
    ];

    private const ATRIBUT_PELAKSANAAN = [
        'foto_bukti_sesudah',
        'catatan_perbaikan',
        'tanggal_selesai',
        'status_penugasan',
    ];

    protected $fillable = [
        ...self::ATRIBUT_DISPOSISI,
        ...self::ATRIBUT_PELAKSANAAN,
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

    public function hasilPerbaikan(): HasOne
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
        return $this->isDitugaskan();
    }

    public function canBeStarted(): bool
    {
        return $this->isDitugaskan() || $this->isDiterima();
    }

    public function canBeCompleted(): bool
    {
        return $this->canBeStarted() || $this->isSedangDikerjakan();
    }

    public function isOverdue(): bool
    {
        $deadline = $this->tenggat_waktu;

        return $deadline !== null && ! $this->isSelesai()
            && $deadline->isPast() && ! $deadline->isToday();
    }

    public function sisaHari(): int
    {
        $deadline = $this->tenggat_waktu;
        if (! $deadline) {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($deadline->copy()->startOfDay(), false);
    }
}
