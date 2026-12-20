<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(protected ?UserLogService $logService = null)
    {
        $this->logService = $logService ?? app(UserLogService::class);
    }

    /**
     * Mendapatkan daftar pengguna dengan paginasi, filter role, dan pencarian.
     */
    public function getPaginatedUsers(?string $search = null, ?string $role = null, int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($role, function ($query, $role) {
                $query->where('role', $role);
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findUser(int $id): User
    {
        return User::findOrFail($id);
    }

    public function createUser(array $data, ?UploadedFile $avatarFile = null): User
    {
        return DB::transaction(function () use ($data, $avatarFile) {
            if ($avatarFile) {
                $data['avatar'] = $this->uploadAvatar($avatarFile);
            }

            $user = User::create($data);

            // AC 6.3: Catat log pembuatan user baru
            $this->logService->log(
                'user_created',
                $user->id,
                null,
                $this->auditSnapshot($user)
            );

            return $user;
        });
    }

    public function updateUser(int $id, array $data, ?UploadedFile $avatarFile = null): User
    {
        return DB::transaction(function () use ($id, $data, $avatarFile) {
            $user = User::findOrFail($id);
            $oldData = $this->auditSnapshot($user);

            $this->validateUserUpdateRules($user, $data);

            $passwordChanged = ! empty($data['password']);
            $payload = $this->prepareUpdatePayload($user, $data, $avatarFile, $passwordChanged);

            $user->update($payload);

            $this->recordUpdateLogs($user, $oldData, $this->auditSnapshot($user), $passwordChanged);

            return $user;
        });
    }

    /**
     * [PBI-05 / AC 5.2 & TC02-02, TC02-04] Mengubah peran (role) pengguna secara langsung.
     * Menerapkan aturan bisnis: Anti Self-Demotion dan pencegahan demosi Admin aktif terakhir.
     */
    public function updateUserRole(int $id, string $newRole): User
    {
        return DB::transaction(function () use ($id, $newRole) {
            $user = User::findOrFail($id);
            $this->ensureCanChangeRole($user, $newRole, auth()->id());

            $oldRole = $user->role;
            $user->update(['role' => $newRole]);

            // [PBI-06 / AC 6.3] Catat mutasi perubahan peran ke tabel audit log
            $this->logService->log(
                'role_changed',
                $user->id,
                ['role' => $oldRole],
                ['role' => $newRole]
            );

            return $user;
        });
    }

    /**
     * [PBI-04 & PBI-06 / TC01-10, TC-LOG-01, TC-LOG-02] Mengubah status aktivasi pengguna (Aktif/Nonaktif).
     */
    public function toggleUserStatus(int $id, ?string $reason = null): User
    {
        return DB::transaction(function () use ($id, $reason) {
            $user = User::findOrFail($id);
            $this->ensureCanDeactivate(
                $user,
                auth()->id(),
                'Anda tidak dapat menonaktifkan akun Anda sendiri saat sedang masuk.'
            );

            $oldStatus = $this->toggleActivation($user);
            $newStatus = ! $oldStatus;

            // [PBI-06 / AC 6.2] Catat aktivitas aktivasi atau nonaktivasi ke log audit
            $action = $newStatus ? 'account_activated' : 'account_deactivated';
            $this->logService->log(
                $action,
                $user->id,
                ['is_active' => $oldStatus],
                ['is_active' => $newStatus],
                $reason
            );

            return $user;
        });
    }

    /**
     * [PBI-04 / IFD-8 / TC01-07, TC01-08, TC01-09] Menghapus akun pengguna dari database.
     * Menerapkan aturan bisnis: Tolak penghapusan jika akun memiliki riwayat transaksi (laporan/disposisi).
     */
    public function deleteUser(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $user = User::findOrFail($id);
            $this->ensureDeletable($user);

            $userData = ['id' => $user->id, ...$user->only(['name', 'email', 'role'])];
            $this->deleteAvatarIfPresent($user);

            // [PBI-06 / AC 6.3] Catat log penghapusan sebelum record user dihapus (FK ON DELETE SET NULL)
            $this->logService->log('user_deleted', $user->id, $userData, null);

            return (bool) $user->delete();
        });
    }

    protected function validateUserUpdateRules(User $user, array $data): void
    {
        $actorId = auth()->id();

        if (isset($data['role'])) {
            $this->ensureCanChangeRole($user, $data['role'], $actorId);
        }

        if (isset($data['is_active']) && ! (bool) $data['is_active']) {
            $this->ensureCanDeactivate($user, $actorId, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
    }

    protected function auditSnapshot(User $user): array
    {
        return $user->only(['name', 'email', 'phone', 'role', 'is_active']);
    }

    protected function ensureCanChangeRole(User $user, string $newRole, ?int $actorId): void
    {
        if ($newRole === $user->role) {
            return;
        }

        if ($actorId === $user->id) {
            throw new \DomainException('Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        if ($user->isLastActiveAdmin() && $newRole !== 'admin') {
            throw new \DomainException('Tidak dapat menurunkan role Admin aktif terakhir. Sistem harus memiliki setidaknya satu Admin yang aktif.');
        }
    }

    protected function ensureCanDeactivate(User $user, ?int $actorId, string $selfMessage): void
    {
        if ($actorId === $user->id) {
            throw new \DomainException($selfMessage);
        }

        if ($user->is_active && $user->isLastActiveAdmin()) {
            throw new \DomainException('Tidak dapat menonaktifkan Admin aktif terakhir. Sistem harus memiliki setidaknya satu Admin yang aktif.');
        }
    }

    protected function toggleActivation(User $user): bool
    {
        $oldStatus = $user->is_active;
        $user->is_active = ! $oldStatus;
        $user->deactivated_at = $user->is_active ? null : now();
        $user->save();

        return $oldStatus;
    }

    protected function ensureDeletable(User $user): void
    {
        if ($user->hasRelatedData()) {
            throw new \DomainException('Pengguna tidak dapat dihapus karena memiliki riwayat transaksi laporan atau penugasan terkait dan hanya dapat dinonaktifkan.');
        }
    }

    protected function prepareUpdatePayload(User $user, array $data, ?UploadedFile $avatarFile, bool $passwordChanged): array
    {
        if ($avatarFile) {
            $this->deleteAvatarIfPresent($user);
            $data['avatar'] = $this->uploadAvatar($avatarFile);
        }

        if (! $passwordChanged) {
            unset($data['password']);
        }

        if (isset($data['is_active'])) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        return $data;
    }

    protected function recordUpdateLogs(User $user, array $oldData, array $newData, bool $passwordChanged): void
    {
        $this->logService->log('user_updated', $user->id, $oldData, $newData);

        if ($passwordChanged) {
            $this->logService->log(
                'password_changed',
                $user->id,
                null,
                ['status' => 'password_updated']
            );
        }

        if (isset($oldData['role'], $newData['role']) && $oldData['role'] !== $newData['role']) {
            $this->logService->log(
                'role_changed',
                $user->id,
                ['role' => $oldData['role']],
                ['role' => $newData['role']]
            );
        }
    }

    protected function deleteAvatarIfPresent(User $user): void
    {
        if ($user->avatar) {
            FileUploadService::deletePublicFile($user->avatar);
        }
    }

    protected function uploadAvatar(UploadedFile $file): string
    {
        return FileUploadService::storePublicFile($file, 'avatars');
    }
}
