<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Berfungsi sebagai model tabel sla_standar untuk menyimpan batas target waktu respon & penyelesaian SLA per kategori (PBI-31, PBI-32, PBI-33)
class SlaStandar extends Model
{
    use HasFactory;

    // Berfungsi sebagai nilai default batas waktu respon (24 jam) jika kategori belum diatur manual
    public const DEFAULT_TARGET_RESPON_JAM = 24;

    // Berfungsi sebagai nilai default batas waktu penyelesaian (168 jam / 7 hari) jika kategori belum diatur manual
    public const DEFAULT_TARGET_SELESAI_JAM = 168;

    // Berfungsi untuk menentukan nama tabel di database yaitu sla_standar
    protected $table = 'sla_standar';

    // Berfungsi untuk menentukan kolom yang boleh diisi secara massal (mass assignment)
    protected $fillable = [
        'kategori_id',
        'target_respon_jam',
        'target_selesai_jam',
        'updated_by',
    ];

    // Berfungsi untuk mengonversi kolom ID dan target waktu jam menjadi tipe integer secara otomatis
    protected function casts(): array
    {
        return [
            'kategori_id' => 'integer',
            'target_respon_jam' => 'integer',
            'target_selesai_jam' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    // Berfungsi untuk menghubungkan data standar SLA ke kategori infrastrukturnya (PBI-33)
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriInfrastruktur::class, 'kategori_id');
    }

    // Berfungsi untuk menghubungkan data standar SLA ke admin yang terakhir mengubahnya (PBI-33)
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Berfungsi untuk memperbarui nilai target respon & selesai jika berubah dan mencatat admin pengubahnya (PBI-33)
    public function applyTargetsIfChanged(int $responBaru, int $selesaiBaru, int $adminId): bool
    {
        $hasChanged = ! $this->exists
            || $this->target_respon_jam !== $responBaru
            || $this->target_selesai_jam !== $selesaiBaru;

        if (! $hasChanged) {
            return false;
        }

        $this->target_respon_jam = $responBaru;
        $this->target_selesai_jam = $selesaiBaru;
        $this->updated_by = $adminId;
        $this->save();

        return true;
    }
}
