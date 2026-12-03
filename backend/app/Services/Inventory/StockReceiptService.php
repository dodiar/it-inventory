<?php

namespace App\Services\Inventory;

use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockReceiptService extends BaseInventoryTransactionService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $actor): StockMovement
    {
        return DB::transaction(function () use ($data, $actor): StockMovement {
            $item = $this->requireQuantityItem((int) $data['item_id']);
            $location = $this->requireStockLocation((int) $data['to_location_id'], 'to_location_id');
            $qty = $this->formatQuantity($data['quantity']);

            $balance = $this->locker->lockBalance($item->id, $location->id, $item->min_stock);
            $this->creditBalance($balance, $qty);

            $movement = $this->createMovement([
                'movement_no' => $this->resolveMovementNo($data['movement_no'] ?? null),
                'item_id' => $item->id,
                'from_location_id' => null,
                'to_location_id' => $location->id,
                'employee_id' => null,
                'created_by_user_id' => $actor->id,
                'reversal_of_movement_id' => null,
                'movement_type' => 'RECEIVE',
                'quantity' => $qty,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(),
            ]);

            $this->auditMovement('STOCK_RECEIVE', $movement, $actor);

            return $movement->load(['item', 'destinationLocation', 'createdBy']);
        });
    }
}
