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
        if ($user->id === $actor->id) {
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                throw new BusinessConflictException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }

            if (array_key_exists('role_id', $data) && (int) $data['role_id'] !== (int) $user->role_id) {
                throw new BusinessConflictException('Anda tidak dapat mengubah role akun Anda sendiri.');
            }
        }

        return DB::transaction(function () use ($user, $data, $actor): User {
            $locked = User::query()->with('role')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();

            $passwordChanged = array_key_exists('password', $data)
                && $data['password'] !== null
                && $data['password'] !== '';

            if (! $passwordChanged) {
                unset($data['password']);
            }

            $isCurrentlyActiveAdmin = $locked->is_active && $locked->role?->code === 'ADMIN';
            if ($isCurrentlyActiveAdmin) {
                $willDeactivate = array_key_exists('is_active', $data) && ! $data['is_active'];
                $willChangeRole = array_key_exists('role_id', $data) && (int) $data['role_id'] !== (int) $locked->role_id;

                if ($willDeactivate || ($willChangeRole && Role::query()->whereKey($data['role_id'])->value('code') !== 'ADMIN')) {
                    $this->ensureAnotherActiveAdminExists($locked->id);
                }
            }

            $locked->update($data);

            if (! $locked->is_active || $passwordChanged) {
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
            $locked = User::query()->with('role')->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active && $locked->role?->code === 'ADMIN') {
                $this->ensureAnotherActiveAdminExists($locked->id);
            }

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

            // User remains is_active = false on restore; admin must explicitly re-activate via PATCH.
            $user->restore();
            $this->audit('RESTORE', $user, $actor, after: $user->toArray());

            return $user->load('role');
        });
    }

    private function ensureAnotherActiveAdminExists(int $excludedUserId): void
    {
        $hasOtherAdmin = User::query()
            ->where('id', '!=', $excludedUserId)
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('code', 'ADMIN'))
            ->exists();

        if (! $hasOtherAdmin) {
            throw new BusinessConflictException('Sistem harus memiliki minimal satu akun ADMIN yang aktif.');
        }
    }
}
