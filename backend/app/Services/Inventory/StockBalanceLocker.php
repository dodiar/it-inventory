<?php

namespace App\Services\Inventory;

use App\Models\StockBalance;
use Illuminate\Support\Facades\DB;

class StockBalanceLocker
{
    public function lockBalance(int $itemId, int $locationId, int|float|string $defaultMinQuantity = 0): StockBalance
    {
        DB::table('stock_balances')->insertOrIgnore([
            'item_id' => $itemId,
            'location_id' => $locationId,
            'quantity' => 0,
            'min_quantity' => $defaultMinQuantity,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return StockBalance::query()
            ->where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Lock two balances in ascending location_id order to prevent deadlocks.
     *
     * @return array{0: StockBalance, 1: StockBalance}
     */
    public function lockPairForTransfer(
        int $itemId,
        int $fromLocationId,
        int $toLocationId,
        int|float|string $defaultMinQuantity = 0,
    ): array {
        $firstId = min($fromLocationId, $toLocationId);
        $secondId = max($fromLocationId, $toLocationId);

        $first = $this->lockBalance($itemId, $firstId, $defaultMinQuantity);
        $second = $this->lockBalance($itemId, $secondId, $defaultMinQuantity);

        return $fromLocationId === $firstId
            ? [$first, $second]
            : [$second, $first];
    }
}
