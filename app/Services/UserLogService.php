<?php

namespace App\Services;

use App\Data\UserLogData;
use App\Data\UserLogFilter;
use App\Models\User;
use App\Models\UserLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserLogService
{
    /**
     * [PBI-06 / AC 6.2, 6.3, 6.6 & TC-LOG-01, TC-LOG-02] Engine Pencatat Log Audit Aktivitas Akun Pengguna.
     * Menerapkan prinsip Append-Only dan sanitasi data sensitif (password/hash tidak pernah dicatat).
     */
    public function log(UserLogData $data): UserLog
    {
        $actorId = $this->resolveActorId($data);
        $targetUserId = $this->resolveExistingUserId($data->targetUserId);

        // [PBI-06] Simpan jejak audit: Aktor, Target, Nilai Sebelum vs Sesudah, IP Client, dan Waktu Server
        return UserLog::create([
            'actor_id' => $actorId,
            'target_user_id' => $targetUserId,
            'action' => $data->action,
            // [PBI-06] Hapus field sensitif (password/token) agar tidak pernah tersimpan di tabel audit log
            'old_value' => $this->sanitizeValues($data->oldValue, ['password', 'remember_token']),
            'new_value' => $this->sanitizeValues($data->newValue, ['password', 'password_confirmation', 'remember_token']),
            'reason' => $data->reason,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * [PBI-06 / AC 6.4, 6.6 & TC-LOG-04] Mendapatkan daftar log audit berpaginasi.
     * Mendukung multi-filter: Jenis Aksi, Target Pengguna, Rentang Tanggal, dan Pencarian Nama/Email.
     */
    public function getPaginatedLogs(?UserLogFilter $filter = null): LengthAwarePaginator
    {
        $filter ??= new UserLogFilter;
        $query = UserLog::with(['actor', 'targetUser']);

        $this->applyUserAndActionFilters($query, $filter);
        $this->applySearchFilter($query, $filter->search);
        $this->applyDateRangeFilter($query, $filter->startDate, $filter->endDate);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filter->perPage)
            ->withQueryString();
    }

    protected function resolveActorId(UserLogData $data): ?int
    {
        if ($data->action === 'login_failed') {
            return null;
        }

        return $this->resolveExistingUserId($data->actorId ?? auth()->id());
    }

    protected function resolveExistingUserId(?int $userId): ?int
    {
        if ($userId === null) {
            return null;
        }

        return User::where('id', $userId)->exists() ? $userId : null;
    }

    protected function sanitizeValues(?array $values, array $sensitiveKeys): ?array
    {
        if (! $values) {
            return $values;
        }

        foreach ($sensitiveKeys as $key) {
            unset($values[$key]);
        }

        return $values;
    }

    protected function applyUserAndActionFilters(Builder $query, UserLogFilter $filter): void
    {
        if ($filter->action) {
            $query->where('action', $filter->action);
        }

        if ($filter->userId) {
            $userId = $filter->userId;
            $query->where(function (Builder $q) use ($userId) {
                $q->where('target_user_id', $userId)
                    ->orWhere('actor_id', $userId);
            });
        }
    }

    protected function applySearchFilter(Builder $query, ?string $search): void
    {
        if (! $search) {
            return;
        }

        $query->where(function (Builder $q) use ($search) {
            foreach (['targetUser', 'actor'] as $relation) {
                $q->orWhereHas($relation, function (Builder $sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            }

            foreach (['old_value->name', 'old_value->email', 'new_value->name', 'new_value->email'] as $jsonColumn) {
                $q->orWhere($jsonColumn, 'like', "%{$search}%");
            }
        });
    }

    protected function applyDateRangeFilter(Builder $query, ?string $startDate, ?string $endDate): void
    {
        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }
    }
}
