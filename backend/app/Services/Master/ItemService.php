<?php

namespace App\Services\Master;

use App\Exceptions\BusinessConflictException;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ItemService extends BaseMasterService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Item
    {
        return DB::transaction(function () use ($data, $actor): Item {
            $item = Item::create($data);
            $this->audit('CREATE', $item, $actor, after: $item->toArray());

            return $item->load(['category', 'unit']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Item $item, array $data, User $actor): Item
    {
        return DB::transaction(function () use ($item, $data, $actor): Item {
            $locked = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if (
                isset($data['tracking_mode'])
                && $data['tracking_mode'] !== $locked->tracking_mode
                && $this->hasOperationalHistory($locked)
            ) {
                throw new BusinessConflictException('Tracking mode tidak dapat diubah karena barang sudah memiliki aset, saldo, atau riwayat stok.');
            }

            if (
                isset($data['unit_id'])
                && (int) $data['unit_id'] !== (int) $locked->unit_id
                && $this->hasOperationalHistory($locked)
            ) {
                throw new BusinessConflictException('Satuan (unit) tidak dapat diubah karena barang sudah memiliki aset, saldo, atau riwayat stok.');
            }

            $before = $locked->toArray();
            $locked->update($data);
            $this->audit('UPDATE', $locked, $actor, before: $before, after: $locked->toArray());

            return $locked->load(['category', 'unit']);
        });
    }

    public function trash(Item $item, User $actor): void
    {
        DB::transaction(function () use ($item, $actor): void {
            $locked = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($this->hasOperationalHistory($locked)) {
                throw new BusinessConflictException('Barang masih memiliki aset, saldo stok, atau riwayat transaksi.');
            }

            $before = $locked->toArray();
            $locked->delete();
            $this->audit('SOFT_DELETE', $locked, $actor, before: $before);
        });
    }

    public function restore(int $id, User $actor): Item
    {
        return DB::transaction(function () use ($id, $actor): Item {
            $item = Item::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if (! Category::query()->whereKey($item->category_id)->exists()) {
                throw new BusinessConflictException('Kategori barang masih berada di Trash.');
            }

            if (! Unit::query()->whereKey($item->unit_id)->exists()) {
                throw new BusinessConflictException('Satuan barang masih berada di Trash.');
            }

            $item->restore();
            $this->audit('RESTORE', $item, $actor, after: $item->toArray());

            return $item->load(['category', 'unit']);
        });
    }

    private function hasOperationalHistory(Item $item): bool
    {
        return $item->assets()->withTrashed()->exists()
            || $item->stockBalances()->exists()
            || $item->stockMovements()->exists();
    }
}
