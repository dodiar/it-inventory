<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetReturnService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function returnAsset(AssetAssignment $assignment, array $data, User $actor): AssetAssignment
    {
        return DB::transaction(function () use ($assignment, $data, $actor): AssetAssignment {
            $asset = Asset::query()->whereKey($assignment->asset_id)->lockForUpdate()->firstOrFail();
            $lockedAssignment = AssetAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($lockedAssignment->returned_at !== null) {
                throw new BusinessConflictException('Penugasan aset ini sudah dikembalikan sebelumnya.');
            }

            if ($asset->status !== 'IN_USE') {
                throw new BusinessConflictException("Aset berstatus {$asset->status} tidak dapat dikembalikan.");
            }

            $returnedAt = isset($data['returned_at']) ? Carbon::parse($data['returned_at']) : now();
            if ($returnedAt->lt($lockedAssignment->issued_at)) {
                throw ValidationException::withMessages([
                    'returned_at' => 'Waktu pengembalian tidak boleh lebih awal dari waktu penyerahan.',
                ]);
            }

            $toLocation = Location::query()->whereKey($data['to_location_id'])->first();
            if ($toLocation === null || ! $toLocation->is_active) {
                throw ValidationException::withMessages([
                    'to_location_id' => 'Lokasi pengembalian tidak ditemukan atau tidak aktif.',
                ]);
            }

            $before = $lockedAssignment->toArray();
            $returnCondition = $data['return_condition'];
            $previousLocationId = $asset->current_location_id;

            $lockedAssignment->update([
                'returned_at' => $returnedAt,
                'returned_by_user_id' => $actor->id,
                'return_condition' => $returnCondition,
                'notes' => $data['notes'] ?? $lockedAssignment->notes,
            ]);

            $asset->forceFill([
                'status' => 'AVAILABLE',
                'asset_condition' => $returnCondition,
                'current_location_id' => $toLocation->id,
            ])->save();

            AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => $lockedAssignment->id,
                'from_location_id' => $previousLocationId,
                'to_location_id' => $toLocation->id,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'RETURN',
                'moved_at' => $returnedAt,
                'reference_no' => $lockedAssignment->handover_ref,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->auditLogger->log(
                action: 'ASSET_RETURN',
                entityType: $lockedAssignment->getTable(),
                entityId: $lockedAssignment->id,
                actor: $actor,
                before: $before,
                after: $lockedAssignment->toArray(),
            );

            return $lockedAssignment->load([
                'asset' => fn ($q) => $q->withTrashed()->with('item'),
                'employee' => fn ($q) => $q->withTrashed(),
                'assignedBy' => fn ($q) => $q->withTrashed(),
                'returnedBy' => fn ($q) => $q->withTrashed(),
            ]);
        });
    }
}
