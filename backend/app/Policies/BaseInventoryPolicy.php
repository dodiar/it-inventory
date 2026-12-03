<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class BaseInventoryPolicy
{
    /**
     * Whether IT_STAFF is allowed to create and update this resource.
     */
    protected bool $staffCanWrite = false;

    public function viewAny(User $user): bool
    {
        return $this->isActiveUser($user)
            && ($this->isAdmin($user) || $this->isStaff($user) || $this->isViewer($user));
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! $this->isActiveUser($user)) {
            return false;
        }

        return $this->isAdmin($user) || ($this->staffCanWrite && $this->isStaff($user));
    }

    public function update(User $user, Model $model): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->isActiveUser($user) && $this->isAdmin($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->isActiveUser($user) && $this->isAdmin($user);
    }

    public function viewTrashed(User $user): bool
    {
        return $this->isActiveUser($user) && $this->isAdmin($user);
    }

    protected function isAdmin(User $user): bool
    {
        return $user->role?->code === 'ADMIN';
    }

    protected function isStaff(User $user): bool
    {
        return $user->role?->code === 'IT_STAFF';
    }

    protected function isViewer(User $user): bool
    {
        return $user->role?->code === 'VIEWER';
    }

    private function isActiveUser(User $user): bool
    {
        return $user->is_active && ! $user->trashed();
    }
}
