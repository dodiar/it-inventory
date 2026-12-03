<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RoleService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Role
    {
        return DB::transaction(function () use ($data, $actor): Role {
            $role = Role::create($data);
            $this->audit('CREATE', $role, $actor, after: $role->toArray());

            return $role;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data, User $actor): Role
    {
        return DB::transaction(function () use ($role, $data, $actor): Role {
            $locked = Role::query()->whereKey($role->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked;
        });
    }

    public function trash(Role $role, User $actor): void
    {
        DB::transaction(function () use ($role, $actor): void {
            $locked = Role::query()->whereKey($role->id)->lockForUpdate()->firstOrFail();

            if ($locked->users()->exists()) {
                throw new BusinessConflictException('Role masih digunakan oleh user aktif.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Role
    {
        return DB::transaction(function () use ($id, $actor): Role {
            $role = Role::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();
            $role->restore();
            $this->audit('RESTORE', $role, $actor, after: $role->toArray());

            return $role;
        });
    }
}
