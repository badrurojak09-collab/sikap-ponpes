<?php

namespace App\Policies;

use App\Models\Pelanggaran;
use App\Models\User;

class PelanggaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaf();
    }

    public function view(User $user, Pelanggaran $pelanggaran): bool
    {
        if ($user->isWali()) {
            return (int) $pelanggaran->santri?->wali_user_id === (int) $user->id;
        }

        return $user->isStaf();
    }

    public function create(User $user): bool
    {
        return $user->bisaInputPelanggaran();
    }

    /** Hanya admin yang boleh menimpa poin secara manual. */
    public function overridePoin(User $user, Pelanggaran $pelanggaran): bool
    {
        return $user->isAdmin();
    }

    /** Ustaz tidak boleh menghapus/membatalkan data pelanggaran maupun audit log. */
    public function delete(User $user, Pelanggaran $pelanggaran): bool
    {
        return $user->isAdmin();
    }
}
