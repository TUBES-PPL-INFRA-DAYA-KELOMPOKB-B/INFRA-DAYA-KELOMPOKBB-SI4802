<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Notifikasi extends Model
{
    use HasFactory;

    public const STATUS_BELUM_DIBACA = 'Belum Dibaca';

    public const STATUS_SUDAH_DIBACA = 'Sudah Dibaca';

    public const TIPE_ADUAN_BARU = 'aduan_baru';

    public const TIPE_LAPORAN_STATUS = 'laporan_status';

    public const TIPE_DISPOSISI_BARU = 'disposisi_baru';

    // Nama tabel di database
    protected $table = 'notifikasi';

    #tabel yang bisa di isi
    protected $fillable = [
        'user_id',
        'laporan_id',
        'nomor_tiket',
        'tipe',
        'judul',
        'pesan',
        'status_laporan',
        'tautan',
        'status',
        'read_at',
    ];

    // Ubah read_at jadi objek tanggal otomatis
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

   
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id');
    }

   
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    // Filter notifikasi belum dibaca (kompatibel skema status)
    public function scopeBelumDibaca(Builder $query): Builder
    {
        if (Schema::hasColumn($this->getTable(), 'status')) {
            return $query->where('status', self::STATUS_BELUM_DIBACA);
        }

        return $query->whereNull('read_at');
    }

   
    public function scopeUnread(Builder $query): Builder
    {
        if (Schema::hasColumn($this->getTable(), 'read_at')) {
            return $query->whereNull('read_at');
        }

        return $this->scopeBelumDibaca($query);
    }

   
    public function isBelumDibaca(): bool
    {
        if (array_key_exists('status', $this->attributes)) {
            return $this->status === self::STATUS_BELUM_DIBACA;
        }

        return $this->read_at === null;
    }

   
    public function isRead(): bool
    {
        return ! $this->isBelumDibaca();
    }

    // Isi read_at dengan waktu sekarang sebagai tanda dibaca
    public function markAsRead(): bool
    {
        if ($this->read_at === null && Schema::hasColumn($this->getTable(), 'read_at')) {
            return $this->update(['read_at' => now()]);
        }

        return true;
    }
}
