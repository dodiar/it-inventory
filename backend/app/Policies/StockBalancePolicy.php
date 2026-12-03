<?php

namespace App\Policies;

use App\Models\StockBalance;
use App\Models\User;

class StockBalancePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveUser($user)
            && in_array($user->role?->code, ['ADMIN', 'IT_STAFF', 'VIEWER'], true);
    }

    public function view(User $user, StockBalance $stockBalance): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, StockBalance $stockBalance): bool
    {
        return false;
    }

    public function delete(User $user, StockBalance $stockBalance): bool
    {
        return false;
    }

    public function restore(User $user, StockBalance $stockBalance): bool
    {
        return false;
    }

    private function isActiveUser(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }
}
