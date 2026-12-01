<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

<<<<<<< HEAD
    public const STATUS_BELUM_DIBACA = 'Belum Dibaca';

    public const STATUS_SUDAH_DIBACA = 'Sudah Dibaca';

    public const TIPE_ADUAN_BARU = 'aduan_baru';

    public const TIPE_LAPORAN_STATUS = 'laporan_status';

    public const TIPE_DISPOSISI_BARU = 'disposisi_baru';

=======
>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
    protected $table = 'notifikasi';

    protected $fillable = [
        'user_id',
<<<<<<< HEAD
        'tipe',
        'judul',
        'pesan',
        'tautan',
        'status',
    ];

=======
        'laporan_id',
        'nomor_tiket',
        'judul',
        'pesan',
        'status_laporan',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

<<<<<<< HEAD
    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BELUM_DIBACA);
    }

    public function isBelumDibaca(): bool
    {
        return $this->status === self::STATUS_BELUM_DIBACA;
    }
}
=======
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): bool
    {
        if ($this->isRead()) {
            return true;
        }

        return $this->update(['read_at' => now()]);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}

>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
