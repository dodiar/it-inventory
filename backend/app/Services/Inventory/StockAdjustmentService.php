<?php

namespace App\Services\Inventory;

use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockAdjustmentService extends BaseInventoryTransactionService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $actor): StockMovement
    {
        return DB::transaction(function () use ($data, $actor): StockMovement {
            $item = $this->requireQuantityItem((int) $data['item_id']);
            $location = $this->requireStockLocation((int) $data['location_id'], 'location_id');
            $qty = $this->formatQuantity($data['quantity']);
            $isIn = $data['direction'] === 'IN';

            $balance = $this->locker->lockBalance($item->id, $location->id, $item->min_stock);

            if ($isIn) {
                $this->creditBalance($balance, $qty);
            } else {
                $this->debitBalance($balance, $qty);
            }

            $movement = $this->createMovement([
                'movement_no' => $this->resolveMovementNo($data['movement_no'] ?? null),
                'item_id' => $item->id,
                'from_location_id' => $isIn ? null : $location->id,
                'to_location_id' => $isIn ? $location->id : null,
                'employee_id' => null,
                'created_by_user_id' => $actor->id,
                'reversal_of_movement_id' => null,
                'movement_type' => $isIn ? 'ADJUST_IN' : 'ADJUST_OUT',
                'quantity' => $qty,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'],
                'occurred_at' => $data['occurred_at'] ?? now(),
            ]);

            $this->auditMovement('STOCK_ADJUSTMENT', $movement, $actor);

            return $movement->load(['item', 'sourceLocation', 'destinationLocation', 'createdBy']);
        });
    }
}
