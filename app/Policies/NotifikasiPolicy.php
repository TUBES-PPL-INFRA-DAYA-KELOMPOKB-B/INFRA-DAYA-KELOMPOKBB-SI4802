<?php

namespace App\Policies;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiPolicy
{
    /**
<<<<<<< HEAD
     * Pengguna hanya boleh melihat notifikasi miliknya sendiri.
=======
     * Warga hanya boleh melihat notifikasi miliknya sendiri (NFR-02).
>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
     */
    public function view(User $user, Notifikasi $notifikasi): bool
    {
        return (int) $notifikasi->user_id === (int) $user->id;
    }

    /**
<<<<<<< HEAD
     * Pengguna hanya boleh mengubah status baca notifikasi miliknya sendiri.
=======
     * Warga hanya boleh menandai dibaca notifikasi miliknya sendiri (NFR-02).
>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
     */
    public function update(User $user, Notifikasi $notifikasi): bool
    {
        return (int) $notifikasi->user_id === (int) $user->id;
    }
}
<<<<<<< HEAD
=======

>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
