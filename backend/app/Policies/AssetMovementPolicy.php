<?php

namespace App\Policies;

use App\Models\AssetMovement;
use App\Models\User;

class AssetMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF', 'VIEWER'], true);
    }

    public function view(User $user, AssetMovement $movement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF'], true);
    }

    public function update(User $user, AssetMovement $movement): bool
    {
        return false;
    }

    public function delete(User $user, AssetMovement $movement): bool
    {
        return false;
    }

    public function restore(User $user, AssetMovement $movement): bool
    {
        return false;
    }

    private function isActiveUser(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }
}
