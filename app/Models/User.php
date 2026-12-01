<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar',
        'role',
        'is_active',
        'deactivated_at',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }

    public function isPimpinan(): bool
    {
        return $this->role === 'pimpinan';
    }

    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    public function penugasanPetugas(): HasMany
    {
        return $this->hasMany(DisposisiPenugasan::class, 'petugas_id');
    }

    public function upvotes(): HasMany
    {
        return $this->hasMany(Upvote::class, 'warga_id');
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'warga_id');
    }

    public function disposisiDibuat(): HasMany
    {
        return $this->hasMany(DisposisiPenugasan::class, 'admin_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'user_id');
    }

    /**
     * [PBI-06] Relasi ke jejak audit log aktivitas di mana user ini menjadi target mutasi.
     */
    public function userLogs(): HasMany
    {
        return $this->hasMany(UserLog::class, 'target_user_id')->latest('created_at');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id')->orderByDesc('created_at');
    }

    /**
     * [PBI-04 / IFD-8] Memeriksa apakah pengguna memiliki riwayat transaksi di sistem.
     * Meliputi: laporan yang diajukan warga, tugas disposisi petugas, atau riwayat status.
     * Mengembalikan true jika ada riwayat (mengharuskan penonaktifan akun, bukan penghapusan).
     */
    public function hasRelatedData(): bool
    {
        return $this->laporanKerusakan()->exists()
            || $this->disposisiDibuat()->exists()
            || $this->penugasanPetugas()->exists()
            || $this->riwayatStatus()->exists();
    }

    /**
     * [PBI-05] Memeriksa apakah pengguna adalah satu-satunya Admin aktif di sistem.
     * Digunakan untuk mencegah demosi atau penonaktifan admin terakhir (Anti Self-Lockout).
     */
    public function isLastActiveAdmin(): bool
    {
        if ($this->role !== 'admin' || ! $this->is_active) {
            return false;
        }

        return static::where('role', 'admin')->where('is_active', true)->count() <= 1;
    }

    public function scopePetugasAktif($query)
    {
        return $query->where('role', 'petugas')->where('is_active', true);
    }
}