<?php

namespace App\Policies;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiPolicy
{
    /**
     * Warga hanya boleh melihat notifikasi miliknya sendiri (NFR-02).
     */
    public function view(User $user, Notifikasi $notifikasi): bool
    {
        return (int) $notifikasi->user_id === (int) $user->id;
    }

    /**
     * Warga hanya boleh menandai dibaca notifikasi miliknya sendiri (NFR-02).
     */
    public function update(User $user, Notifikasi $notifikasi): bool
    {
        return (int) $notifikasi->user_id === (int) $user->id;
    }
}

