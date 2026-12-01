<?php

namespace App\Policies;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiPolicy
{
    /**
     * Pengguna hanya boleh melihat notifikasi miliknya sendiri.
     */
    public function view(User $user, Notifikasi $notifikasi): bool
    {
        return (int) $notifikasi->user_id === (int) $user->id;
    }

    /**
     * Pengguna hanya boleh mengubah status baca notifikasi miliknya sendiri.
     */
    public function update(User $user, Notifikasi $notifikasi): bool
    {
        return (int) $notifikasi->user_id === (int) $user->id;
    }
}
