<?php

namespace App\Policies;

use App\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF', 'VIEWER'], true);
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF'], true);
    }

    public function reverse(User $user, StockMovement $stockMovement): bool
    {
        return $this->create($user);
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }

    public function restore(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }

    private function isActiveUser(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }
}
