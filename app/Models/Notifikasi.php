<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    public const STATUS_BELUM_DIBACA = 'Belum Dibaca';

    public const STATUS_SUDAH_DIBACA = 'Sudah Dibaca';

    public const TIPE_ADUAN_BARU = 'aduan_baru';

    public const TIPE_LAPORAN_STATUS = 'laporan_status';

    public const TIPE_DISPOSISI_BARU = 'disposisi_baru';

    protected $table = 'notifikasi';

    protected $fillable = [
        'user_id',
        'tipe',
        'judul',
        'pesan',
        'tautan',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BELUM_DIBACA);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $this->scopeBelumDibaca($query);
    }

    public function isBelumDibaca(): bool
    {
        return $this->status === self::STATUS_BELUM_DIBACA;
    }
}
