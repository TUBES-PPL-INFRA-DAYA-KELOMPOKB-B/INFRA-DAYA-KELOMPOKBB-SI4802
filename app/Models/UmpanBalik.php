<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class UmpanBalik extends Model
{
    use HasFactory;

    protected $table = 'umpan_balik';

    protected $fillable = [
        'laporan_id',
        'warga_id',
        'skor_rating',
        'ulasan',
        'rating',
        'ulasan',
        'komentar',
        'kecepatan_penanganan',
        'kualitas_perbaikan',
        'is_tampil_publik',
    ];

    protected function casts(): array
    {
        return [
            'skor_rating' => 'integer',
            'rating' => 'integer',
            'kecepatan_penanganan' => 'integer',
            'kualitas_perbaikan' => 'integer',
            'is_tampil_publik' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (UmpanBalik $model) {
            if (Schema::hasColumn($model->getTable(), 'skor_rating')) {
                if ($model->skor_rating !== null && $model->rating === null) {
                    $model->rating = $model->skor_rating;
                } elseif ($model->rating !== null && $model->skor_rating === null) {
                    $model->skor_rating = $model->rating;
                }
            }

            if ($model->ulasan !== null && $model->komentar === null) {
                $model->komentar = $model->ulasan;
            } elseif ($model->komentar !== null && $model->ulasan === null) {
                $model->ulasan = $model->komentar;
            }
        });
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id');
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warga_id');
    }

    public function getUlasanTextAttribute(): ?string
    {
        return $this->ulasan ?? $this->komentar;
    }
}
