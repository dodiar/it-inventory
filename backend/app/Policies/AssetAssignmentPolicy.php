<?php

namespace App\Policies;

use App\Models\AssetAssignment;
use App\Models\User;

class AssetAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF', 'VIEWER'], true);
    }

    public function view(User $user, AssetAssignment $assignment): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF'], true);
    }

    public function returnAsset(User $user, AssetAssignment $assignment): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, AssetAssignment $assignment): bool
    {
        return false;
    }

    public function restore(User $user, AssetAssignment $assignment): bool
    {
        return false;
    }

    private function isActiveUser(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }
}
