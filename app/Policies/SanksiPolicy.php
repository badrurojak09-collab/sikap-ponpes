<?php

namespace App\Policies;

use App\Models\Sanksi;
use App\Models\User;

class SanksiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaf();
    }

    public function view(User $user, Sanksi $sanksi): bool
    {
        return $user->isStaf();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isKeamanan();
    }

    public function update(User $user, Sanksi $sanksi): bool
    {
        return $user->isAdmin() || $user->isKeamanan();
    }

    public function delete(User $user, Sanksi $sanksi): bool
    {
        return $user->isAdmin();
    }
}
