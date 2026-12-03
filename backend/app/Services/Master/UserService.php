<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $user = User::create($data);
            $this->audit('CREATE', $user, $actor, after: $user->toArray());

            return $user->load('role');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();

            if (array_key_exists('password', $data) && ($data['password'] === null || $data['password'] === '')) {
                unset($data['password']);
            }

            $locked->update($data);

            if (! $locked->is_active) {
                $locked->tokens()->delete();
            }

            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked->load('role');
        });
    }

    public function trash(User $user, User $actor): void
    {
        if ($user->id === $actor->id) {
            throw new BusinessConflictException('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        DB::transaction(function () use ($user, $actor): void {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();

            $locked->forceFill(['is_active' => false])->save();
            $locked->tokens()->delete();
            $locked->delete();

            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): User
    {
        return DB::transaction(function () use ($id, $actor): User {
            $user = User::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if (! Role::query()->whereKey($user->role_id)->exists()) {
                throw new BusinessConflictException('Role milik user ini sedang berada di Trash.');
            }

            $user->restore();
            $this->audit('RESTORE', $user, $actor, after: $user->toArray());

            return $user->load('role');
        });
    }
}
