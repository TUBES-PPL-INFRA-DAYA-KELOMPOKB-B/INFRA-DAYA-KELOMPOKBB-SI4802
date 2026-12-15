<?php

namespace App\Services;

use App\Data\UserLogData;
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
        $query = User::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        return $query
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findUser(int $id): User
    {
        return User::findOrFail($id);
    }

    /**
     * [PBI-04] Membuat akun pengguna baru dalam satu transaksi database.
     * Password otomatis di-hash (Bcrypt) melalui cast 'hashed' pada model User.
     */
    public function createUser(array $data, ?UploadedFile $avatarFile = null): User
    {
        return DB::transaction(function () use ($data, $avatarFile) {
            if ($avatarFile) {
                $data['avatar'] = $this->uploadAvatar($avatarFile);
            }

            $user = User::create($data);

            // AC 6.3: Catat log pembuatan user baru
            $this->logService->log(UserLogData::from([
                'action' => 'user_created',
                'targetUserId' => $user->id,
                'newValue' => $user->only(['name', 'email', 'phone', 'role', 'is_active']),
            ]));

            return $user;
        });
    }

    /**
     * [PBI-04] Memperbarui data pengguna; password hanya diubah jika diisi.
     * Mencatat nilai sebelum dan sesudah perubahan ke log audit dalam transaksi yang sama.
     */
    public function updateUser(int $id, array $data, ?UploadedFile $avatarFile = null): User
    {
        return DB::transaction(function () use ($id, $data, $avatarFile) {
            $user = User::findOrFail($id);
            $oldData = $user->only(['name', 'email', 'phone', 'role', 'is_active']);

            $this->validateUserUpdateRules($user, $data);

            $passwordChanged = ! empty($data['password']);
            $payload = $this->prepareUpdatePayload($user, $data, $avatarFile);

            $user->update($payload);

            $this->recordUpdateLogs($user, [
                'old' => $oldData,
                'new' => $user->only(['name', 'email', 'phone', 'role', 'is_active']),
                'passwordChanged' => $passwordChanged,
            ]);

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
            $this->ensureCanChangeRole($user, $newRole);

            $oldRole = $user->role;
            $user->update(['role' => $newRole]);

            // [PBI-06 / AC 6.3] Catat mutasi perubahan peran ke tabel audit log
            $this->logService->log(UserLogData::from([
                'action' => 'role_changed',
                'targetUserId' => $user->id,
                'oldValue' => ['role' => $oldRole],
                'newValue' => ['role' => $newRole],
            ]));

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
                'Anda tidak dapat menonaktifkan akun Anda sendiri saat sedang masuk.'
            );

            $oldStatus = $this->toggleActivation($user);
            $newStatus = ! $oldStatus;

            // [PBI-06 / AC 6.2] Catat aktivitas aktivasi atau nonaktivasi ke log audit
            $action = $newStatus ? 'account_activated' : 'account_deactivated';
            $this->logService->log(UserLogData::from([
                'action' => $action,
                'targetUserId' => $user->id,
                'oldValue' => ['is_active' => $oldStatus],
                'newValue' => ['is_active' => $newStatus],
                'reason' => $reason,
            ]));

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
            if ($user->hasRelatedData()) {
                throw new \DomainException('Pengguna tidak dapat dihapus karena memiliki riwayat transaksi laporan atau penugasan terkait dan hanya dapat dinonaktifkan.');
            }

            $userData = ['id' => $user->id, ...$user->only(['name', 'email', 'role'])];
            $this->deleteAvatarIfPresent($user);

            // [PBI-06 / AC 6.3] Catat log penghapusan sebelum record user dihapus (FK ON DELETE SET NULL)
            $this->logService->log(UserLogData::from([
                'action' => 'user_deleted',
                'targetUserId' => $user->id,
                'oldValue' => $userData,
            ]));

            return (bool) $user->delete();
        });
    }

    protected function validateUserUpdateRules(User $user, array $data): void
    {
        if (isset($data['role'])) {
            $this->ensureCanChangeRole($user, $data['role']);
        }

        if (isset($data['is_active']) && ! (bool) $data['is_active']) {
            $this->ensureCanDeactivate($user, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
    }

    protected function ensureCanChangeRole(User $user, string $newRole): void
    {
        if ($newRole === $user->role) {
            return;
        }

        if (auth()->id() === $user->id) {
            throw new \DomainException('Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        if ($user->isLastActiveAdmin() && $newRole !== 'admin') {
            throw new \DomainException('Tidak dapat menurunkan role Admin aktif terakhir. Sistem harus memiliki setidaknya satu Admin yang aktif.');
        }
    }

    protected function ensureCanDeactivate(User $user, string $selfMessage): void
    {
        if (auth()->id() === $user->id) {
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

    protected function prepareUpdatePayload(User $user, array $data, ?UploadedFile $avatarFile = null): array
    {
        if ($avatarFile) {
            $this->deleteAvatarIfPresent($user);
            $data['avatar'] = $this->uploadAvatar($avatarFile);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if (isset($data['is_active'])) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        return $data;
    }

    protected function recordUpdateLogs(User $user, array $auditContext): void
    {
        $oldData = $auditContext['old'];
        $newData = $auditContext['new'];

        $this->logService->log(UserLogData::from([
            'action' => 'user_updated',
            'targetUserId' => $user->id,
            'oldValue' => $oldData,
            'newValue' => $newData,
        ]));

        if (! empty($auditContext['passwordChanged'])) {
            $this->logService->log(UserLogData::from([
                'action' => 'password_changed',
                'targetUserId' => $user->id,
                'newValue' => ['status' => 'password_updated'],
            ]));
        }

        if (isset($oldData['role'], $newData['role']) && $oldData['role'] !== $newData['role']) {
            $this->logService->log(UserLogData::from([
                'action' => 'role_changed',
                'targetUserId' => $user->id,
                'oldValue' => ['role' => $oldData['role']],
                'newValue' => ['role' => $newData['role']],
            ]));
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
