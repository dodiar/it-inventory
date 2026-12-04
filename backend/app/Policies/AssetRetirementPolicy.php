<?php

namespace App\Policies;

use App\Models\AssetRetirement;
use App\Models\User;

class AssetRetirementPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF', 'VIEWER'], true);
    }

    public function view(User $user, AssetRetirement $retirement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isActiveUser($user)
            && $user->role?->code === 'ADMIN';
    }

    public function update(User $user, AssetRetirement $retirement): bool
    {
        return false;
    }

    public function delete(User $user, AssetRetirement $retirement): bool
    {
        return false;
    }

    public function restore(User $user, AssetRetirement $retirement): bool
    {
        return false;
    }

    private function isActiveUser(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }
}
