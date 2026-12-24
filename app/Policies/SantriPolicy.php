<?php

namespace App\Policies;

use App\Models\Santri;
use App\Models\User;

class SantriPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaf();
    }

    public function view(User $user, Santri $santri): bool
    {
        if ($user->isAdmin() || $user->isKeamanan() || $user->isPengasuh() || $user->isPemilik()) {
            return true;
        }

        if ($user->isUstaz()) {
            return (int) $santri->pembimbing_id === (int) $user->id || $santri->pembimbing_id === null;
        }

        if ($user->isWali()) {
            return (int) $santri->wali_user_id === (int) $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Santri $santri): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Santri $santri): bool
    {
        return $user->isAdmin();
    }
}
