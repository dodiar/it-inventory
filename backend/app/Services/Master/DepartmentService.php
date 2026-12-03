<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DepartmentService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Department
    {
        return DB::transaction(function () use ($data, $actor): Department {
            $department = Department::create($data);
            $this->audit('CREATE', $department, $actor, after: $department->toArray());

            return $department;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Department $department, array $data, User $actor): Department
    {
        return DB::transaction(function () use ($department, $data, $actor): Department {
            $locked = Department::query()->whereKey($department->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked;
        });
    }

    public function trash(Department $department, User $actor): void
    {
        DB::transaction(function () use ($department, $actor): void {
            $locked = Department::query()->whereKey($department->id)->lockForUpdate()->firstOrFail();

            if ($locked->employees()->exists()) {
                throw new BusinessConflictException('Departemen masih digunakan oleh pegawai aktif.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Department
    {
        return DB::transaction(function () use ($id, $actor): Department {
            $department = Department::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();
            $department->restore();
            $this->audit('RESTORE', $department, $actor, after: $department->toArray());

            return $department;
        });
    }
}
