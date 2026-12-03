<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UnitService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Unit
    {
        return DB::transaction(function () use ($data, $actor): Unit {
            $unit = Unit::create($data);
            $this->audit('CREATE', $unit, $actor, after: $unit->toArray());

            return $unit;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Unit $unit, array $data, User $actor): Unit
    {
        return DB::transaction(function () use ($unit, $data, $actor): Unit {
            $locked = Unit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();
            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked;
        });
    }

    public function trash(Unit $unit, User $actor): void
    {
        DB::transaction(function () use ($unit, $actor): void {
            $locked = Unit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();

            if ($locked->items()->exists()) {
                throw new BusinessConflictException('Satuan masih digunakan oleh item aktif.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Unit
    {
        return DB::transaction(function () use ($id, $actor): Unit {
            $unit = Unit::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();
            $unit->restore();
            $this->audit('RESTORE', $unit, $actor, after: $unit->toArray());

            return $unit;
        });
    }
}
