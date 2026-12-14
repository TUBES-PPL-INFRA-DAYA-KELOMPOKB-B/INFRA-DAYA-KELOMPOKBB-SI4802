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

    /**
     * Ringkasan atribut pengguna untuk pencatatan log audit.
     */
    public function auditSnapshot(): array
    {
        return $this->only(['name', 'email', 'phone', 'role', 'is_active']);
    }

    /**
     * Ringkasan identitas pengguna sebelum penghapusan akun.
     */
    public function deletionSnapshot(): array
    {
        return ['id' => $this->id, ...$this->only(['name', 'email', 'role'])];
    }

    /**
     * Memvalidasi aturan perubahan role: larangan mengubah role sendiri dan demosi Admin terakhir.
     */
    public function ensureCanChangeRole(string $newRole, ?int $actorId): void
    {
        if ($newRole === $this->role) {
            return;
        }

        if ($actorId === $this->id) {
            throw new \DomainException('Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        if ($this->isLastActiveAdmin() && $newRole !== 'admin') {
            throw new \DomainException('Tidak dapat menurunkan role Admin aktif terakhir. Sistem harus memiliki setidaknya satu Admin yang aktif.');
        }
    }

    /**
     * Memvalidasi aturan penonaktifan akun: larangan menonaktifkan diri sendiri dan Admin terakhir.
     */
    public function ensureCanDeactivate(?int $actorId, string $selfMessage = 'Anda tidak dapat menonaktifkan akun Anda sendiri.'): void
    {
        if ($actorId === $this->id) {
            throw new \DomainException($selfMessage);
        }

        if ($this->is_active && $this->isLastActiveAdmin()) {
            throw new \DomainException('Tidak dapat menonaktifkan Admin aktif terakhir. Sistem harus memiliki setidaknya satu Admin yang aktif.');
        }
    }

    /**
     * Membalikkan status aktif akun dan memperbarui timestamp penonaktifan.
     */
    public function toggleActivation(): bool
    {
        $oldStatus = $this->is_active;
        $this->is_active = ! $oldStatus;
        $this->deactivated_at = $this->is_active ? null : now();
        $this->save();

        return $oldStatus;
    }

    /**
     * Memastikan akun belum memiliki riwayat transaksi sebelum dihapus permanen.
     */
    public function ensureDeletable(): void
    {
        if ($this->hasRelatedData()) {
            throw new \DomainException('Pengguna tidak dapat dihapus karena memiliki riwayat transaksi laporan atau penugasan terkait dan hanya dapat dinonaktifkan.');
        }
    }

    public function scopePetugasAktif($query)
    {
        return $query->where('role', 'petugas')->where('is_active', true);
    }
}