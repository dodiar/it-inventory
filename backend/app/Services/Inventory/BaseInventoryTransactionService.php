<?php

namespace App\Services\Inventory;

use App\Exceptions\BusinessConflictException;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class BaseInventoryTransactionService
{
    public function __construct(
        protected readonly StockBalanceLocker $locker,
        protected readonly AuditLogger $auditLogger,
    ) {}

    protected function requireQuantityItem(int $itemId): Item
    {
        $item = Item::query()->whereKey($itemId)->first();

        if ($item === null || ! $item->is_active) {
            throw ValidationException::withMessages([
                'item_id' => 'Item tidak ditemukan atau tidak aktif.',
            ]);
        }

        if ($item->tracking_mode !== 'QUANTITY') {
            throw new BusinessConflictException('Item bertipe SERIALIZED tidak dapat diproses melalui transaksi stok kuantitas.');
        }

        return $item;
    }

    protected function requireStockLocation(int $locationId, string $field = 'location_id'): Location
    {
        $location = Location::query()->whereKey($locationId)->first();

        if ($location === null || ! $location->is_active) {
            throw ValidationException::withMessages([
                $field => 'Lokasi tidak ditemukan atau tidak aktif.',
            ]);
        }

        if (! $location->is_stock_location) {
            throw ValidationException::withMessages([
                $field => 'Lokasi ini bukan lokasi penyimpanan stok (is_stock_location = false).',
            ]);
        }

        return $location;
    }

    protected function formatQuantity(float|int|string $quantity): string
    {
        return bcadd((string) $quantity, '0', 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createMovement(array $attributes): StockMovement
    {
        try {
            return StockMovement::create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw new BusinessConflictException('Nomor transaksi atau reversal sudah terdaftar.');
        }
    }

    protected function creditBalance(StockBalance $balance, string $qty): void
    {
        $balance->quantity = bcadd((string) $balance->quantity, $qty, 3);
        $balance->save();
    }

    protected function debitBalance(StockBalance $balance, string $qty): void
    {
        if (bccomp((string) $balance->quantity, $qty, 3) < 0) {
            throw new BusinessConflictException('Stok tidak mencukupi.');
        }

        $balance->quantity = bcsub((string) $balance->quantity, $qty, 3);
        $balance->save();
    }

    protected function resolveMovementNo(?string $movementNo): string
    {
        if ($movementNo !== null && $movementNo !== '') {
            return $movementNo;
        }

        return 'SM-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));
    }

    protected function auditMovement(string $action, StockMovement $movement, User $actor): void
    {
        $this->auditLogger->log(
            action: $action,
            entityType: $movement->getTable(),
            entityId: $movement->id,
            actor: $actor,
            after: $movement->toArray(),
        );
    }
}
