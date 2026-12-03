<?php

namespace App\Services\Inventory;

use App\Exceptions\BusinessConflictException;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockReversalService extends BaseInventoryTransactionService
{
    public function handle(StockMovement $original, User $actor, string $reason): StockMovement
    {
        return DB::transaction(function () use ($original, $actor, $reason): StockMovement {
            $locked = StockMovement::query()->whereKey($original->id)->lockForUpdate()->firstOrFail();

            if ($locked->reversal_of_movement_id !== null) {
                throw new BusinessConflictException('Transaksi reversal tidak dapat dibalik kembali.');
            }

            if (StockMovement::query()->where('reversal_of_movement_id', $locked->id)->exists()) {
                throw new BusinessConflictException('Transaksi ini sudah pernah di-reverse.');
            }

            $qty = $this->formatQuantity($locked->quantity);
            $reversalType = match ($locked->movement_type) {
                'RECEIVE', 'ADJUST_IN', 'RETURN' => 'ADJUST_OUT',
                'ISSUE', 'ADJUST_OUT' => 'ADJUST_IN',
                'TRANSFER' => 'TRANSFER',
            };

            if ($locked->movement_type === 'TRANSFER') {
                $fromId = (int) $locked->from_location_id;
                $toId = (int) $locked->to_location_id;
                [$destBalance, $sourceBalance] = $this->locker->lockPairForTransfer($locked->item_id, $toId, $fromId);
                $this->debitBalance($destBalance, $qty);
                $this->creditBalance($sourceBalance, $qty);

                $newFrom = $toId;
                $newTo = $fromId;
            } elseif (in_array($locked->movement_type, ['RECEIVE', 'ADJUST_IN', 'RETURN'], true)) {
                $toId = (int) $locked->to_location_id;
                $balance = $this->locker->lockBalance($locked->item_id, $toId);
                $this->debitBalance($balance, $qty);

                $newFrom = $toId;
                $newTo = null;
            } else {
                $fromId = (int) $locked->from_location_id;
                $balance = $this->locker->lockBalance($locked->item_id, $fromId);
                $this->creditBalance($balance, $qty);

                $newFrom = null;
                $newTo = $fromId;
            }

            $reversal = $this->createMovement([
                'movement_no' => $this->resolveMovementNo(null),
                'item_id' => $locked->item_id,
                'from_location_id' => $newFrom,
                'to_location_id' => $newTo,
                'employee_id' => $locked->employee_id,
                'created_by_user_id' => $actor->id,
                'reversal_of_movement_id' => $locked->id,
                'movement_type' => $reversalType,
                'quantity' => $qty,
                'reference_no' => $locked->movement_no,
                'notes' => $reason,
                'occurred_at' => now(),
            ]);

            $this->auditMovement('STOCK_REVERSAL', $reversal, $actor);

            return $reversal->load([
                'item' => fn ($q) => $q->withTrashed(),
                'sourceLocation' => fn ($q) => $q->withTrashed(),
                'destinationLocation' => fn ($q) => $q->withTrashed(),
                'employee' => fn ($q) => $q->withTrashed(),
                'createdBy' => fn ($q) => $q->withTrashed(),
                'reversalOf',
            ]);
        });
    }
}
