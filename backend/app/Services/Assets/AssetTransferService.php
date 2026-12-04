<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetTransferService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function transfer(array $data, User $actor): AssetMovement
    {
        return DB::transaction(function () use ($data, $actor): AssetMovement {
            $asset = Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();

            if (in_array($asset->status, ['RETIRED', 'LOST', 'MAINTENANCE'], true)) {
                throw new BusinessConflictException("Aset berstatus {$asset->status} tidak dapat dimutasikan.");
            }

            $toLocation = Location::query()->whereKey($data['to_location_id'])->first();
            if ($toLocation === null || ! $toLocation->is_active) {
                throw ValidationException::withMessages([
                    'to_location_id' => 'Lokasi tujuan tidak ditemukan atau tidak aktif.',
                ]);
            }

            if ($asset->current_location_id === $toLocation->id) {
                throw new BusinessConflictException('Aset sudah berada di lokasi tujuan tersebut.');
            }

            $fromLocationId = $asset->current_location_id;

            $asset->forceFill([
                'current_location_id' => $toLocation->id,
            ])->save();

            $activeAssignmentId = $asset->status === 'IN_USE'
                ? $asset->activeAssignment()->value('id')
                : null;

            $movement = AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => $activeAssignmentId,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocation->id,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'TRANSFER',
                'moved_at' => $data['moved_at'] ?? now(),
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->auditLogger->log(
                action: 'ASSET_TRANSFER',
                entityType: $movement->getTable(),
                entityId: $movement->id,
                actor: $actor,
                after: $movement->toArray(),
            );

            return $movement->load(['asset.item', 'fromLocation', 'toLocation', 'createdBy']);
        });
    }
}
