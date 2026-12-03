<?php

namespace App\Services\Inventory;

use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService extends BaseInventoryTransactionService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $actor): StockMovement
    {
        $fromId = (int) $data['from_location_id'];
        $toId = (int) $data['to_location_id'];

        if ($fromId === $toId) {
            throw ValidationException::withMessages([
                'to_location_id' => 'Lokasi tujuan harus berbeda dengan lokasi asal.',
            ]);
        }

        return DB::transaction(function () use ($data, $actor, $fromId, $toId): StockMovement {
            $item = $this->requireQuantityItem((int) $data['item_id']);
            $fromLocation = $this->requireStockLocation($fromId, 'from_location_id');
            $toLocation = $this->requireStockLocation($toId, 'to_location_id');
            $qty = $this->formatQuantity($data['quantity']);

            [$fromBalance, $toBalance] = $this->locker->lockPairForTransfer(
                $item->id,
                $fromLocation->id,
                $toLocation->id,
                $item->min_stock,
            );

            $this->debitBalance($fromBalance, $qty);
            $this->creditBalance($toBalance, $qty);

            $movement = $this->createMovement([
                'movement_no' => $this->resolveMovementNo($data['movement_no'] ?? null),
                'item_id' => $item->id,
                'from_location_id' => $fromLocation->id,
                'to_location_id' => $toLocation->id,
                'employee_id' => null,
                'created_by_user_id' => $actor->id,
                'reversal_of_movement_id' => null,
                'movement_type' => 'TRANSFER',
                'quantity' => $qty,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(),
            ]);

            $this->auditMovement('STOCK_TRANSFER', $movement, $actor);

            return $movement->load(['item', 'sourceLocation', 'destinationLocation', 'createdBy']);
        });
    }
}
