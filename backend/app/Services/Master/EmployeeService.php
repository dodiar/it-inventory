<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EmployeeService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($data, $actor): Employee {
            $employee = Employee::create($data);
            $this->audit('CREATE', $employee, $actor, after: $employee->toArray());

            return $employee->load(['department', 'homeLocation', 'user']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Employee $employee, array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($employee, $data, $actor): Employee {
            $locked = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked->load(['department', 'homeLocation', 'user']);
        });
    }

    public function trash(Employee $employee, User $actor): void
    {
        DB::transaction(function () use ($employee, $actor): void {
            $locked = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            if ($locked->assignments()->whereNull('returned_at')->exists()) {
                throw new BusinessConflictException('Pegawai masih memiliki penugasan aset aktif.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Employee
    {
        return DB::transaction(function () use ($id, $actor): Employee {
            $employee = Employee::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if (! Department::query()->whereKey($employee->department_id)->exists()) {
                throw new BusinessConflictException('Departemen pegawai masih berada di Trash.');
            }

            if ($employee->home_location_id !== null && ! Location::query()->whereKey($employee->home_location_id)->exists()) {
                throw new BusinessConflictException('Lokasi kerja pegawai masih berada di Trash.');
            }

            if ($employee->user_id !== null && ! User::query()->whereKey($employee->user_id)->exists()) {
                throw new BusinessConflictException('Akun user terkait masih berada di Trash.');
            }

            $employee->restore();
            $this->audit('RESTORE', $employee, $actor, after: $employee->toArray());

            return $employee->load(['department', 'homeLocation', 'user']);
        });
    }
}
