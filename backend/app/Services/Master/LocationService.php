<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LocationService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Location
    {
        return DB::transaction(function () use ($data, $actor): Location {
            $location = Location::create($data);
            $this->audit('CREATE', $location, $actor, after: $location->toArray());

            return $location->load('parent');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Location $location, array $data, User $actor): Location
    {
        return DB::transaction(function () use ($location, $data, $actor): Location {
            $locked = Location::query()->whereKey($location->id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('parent_id', $data)) {
                $parentId = $data['parent_id'] !== null ? (int) $data['parent_id'] : null;
                $this->ensureNoHierarchyCycle(Location::class, $locked->id, $parentId);
            }

            if (
                array_key_exists('is_stock_location', $data)
                && ! $data['is_stock_location']
                && $locked->stockBalances()->where('quantity', '>', 0)->exists()
            ) {
                throw new BusinessConflictException('Status lokasi stok tidak dapat dinonaktifkan karena masih memiliki saldo stok aktif.');
            }

            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked->load('parent');
        });
    }

    public function trash(Location $location, User $actor): void
    {
        DB::transaction(function () use ($location, $actor): void {
            $locked = Location::query()->whereKey($location->id)->lockForUpdate()->firstOrFail();

            $hasDependencies = $locked->children()->exists()
                || Employee::query()->where('home_location_id', $locked->id)->exists()
                || $locked->assets()->exists()
                || $locked->stockBalances()->where('quantity', '>', 0)->exists();

            if ($hasDependencies) {
                throw new BusinessConflictException('Lokasi masih memiliki sub-lokasi, pegawai, aset, atau stok aktif.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Location
    {
        return DB::transaction(function () use ($id, $actor): Location {
            $location = Location::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($location->parent_id !== null && ! Location::query()->whereKey($location->parent_id)->exists()) {
                throw new BusinessConflictException('Parent lokasi masih berada di Trash.');
            }

            $location->restore();
            $this->audit('RESTORE', $location, $actor, after: $location->toArray());

            return $location->load('parent');
        });
    }
}
