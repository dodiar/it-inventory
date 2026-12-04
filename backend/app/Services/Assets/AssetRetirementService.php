<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Models\AssetRetirement;
use App\Models\MaintenanceTicket;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetRetirementService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function retire(array $data, User $actor): AssetRetirement
    {
        return DB::transaction(function () use ($data, $actor): AssetRetirement {
            $asset = Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();

            if ($asset->status === 'RETIRED' || AssetRetirement::query()->where('asset_id', $asset->id)->exists()) {
                throw new BusinessConflictException('Aset ini sudah berstatus RETIRED.');
            }

            if (AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('returned_at')->exists()) {
                throw new BusinessConflictException('Aset yang masih memiliki penugasan aktif tidak dapat di-retire. Lakukan pengembalian terlebih dahulu.');
            }

            if (MaintenanceTicket::query()->where('asset_id', $asset->id)->whereIn('status', ['OPEN', 'IN_PROGRESS'])->exists()) {
                throw new BusinessConflictException('Aset yang masih memiliki tiket maintenance aktif tidak dapat di-retire.');
            }

            $approver = User::query()
                ->with('role')
                ->whereKey($data['approved_by_user_id'])
                ->first();

            if ($approver === null || ! $approver->is_active || $approver->role?->code !== 'ADMIN') {
                throw ValidationException::withMessages([
                    'approved_by_user_id' => 'Approver harus berupa pengguna ADMIN yang aktif.',
                ]);
            }

            $effectiveAt = $data['effective_at'] ?? now();
            $fromLocationId = $asset->current_location_id;

            try {
                $retirement = AssetRetirement::create([
                    'asset_id' => $asset->id,
                    'approved_by_user_id' => $approver->id,
                    'recorded_by_user_id' => $actor->id,
                    'retirement_type' => $data['retirement_type'],
                    'reason' => $data['reason'],
                    'reference_no' => $data['reference_no'] ?? null,
                    'effective_at' => $effectiveAt,
                    'notes' => $data['notes'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new BusinessConflictException('Aset ini sudah berstatus RETIRED.');
            }

            $asset->forceFill([
                'status' => 'RETIRED',
            ])->save();

            AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => null,
                'from_location_id' => $fromLocationId,
                'to_location_id' => null,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'RETIRE',
                'moved_at' => $effectiveAt,
                'reference_no' => $retirement->reference_no,
                'notes' => $retirement->reason,
            ]);

            $this->auditLogger->log(
                action: 'ASSET_RETIRE',
                entityType: $retirement->getTable(),
                entityId: $retirement->id,
                actor: $actor,
                after: $retirement->toArray(),
            );

            return $retirement->load([
                'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
                'approvedBy' => fn ($q) => $q->withTrashed(),
                'recordedBy' => fn ($q) => $q->withTrashed(),
            ]);
        });
    }
}
