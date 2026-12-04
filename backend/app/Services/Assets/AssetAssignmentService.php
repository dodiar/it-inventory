<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetAssignmentService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function assign(array $data, User $actor): AssetAssignment
    {
        return DB::transaction(function () use ($data, $actor): AssetAssignment {
            $asset = Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();

            if ($asset->status !== 'AVAILABLE') {
                throw new BusinessConflictException("Aset berstatus {$asset->status} tidak dapat ditugaskan.");
            }

            if (AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('returned_at')->exists()) {
                throw new BusinessConflictException('Aset sudah memiliki penugasan aktif.');
            }

            $employee = Employee::query()->whereKey($data['employee_id'])->first();
            if ($employee === null || ! $employee->is_active) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Pegawai tidak ditemukan atau tidak aktif.',
                ]);
            }

            $targetLocationId = isset($data['target_location_id'])
                ? (int) $data['target_location_id']
                : ($employee->home_location_id ?? $asset->current_location_id);

            if ($targetLocationId !== null) {
                $location = Location::query()->whereKey($targetLocationId)->first();
                if ($location === null || ! $location->is_active) {
                    throw ValidationException::withMessages([
                        'target_location_id' => 'Lokasi tujuan tidak ditemukan atau tidak aktif.',
                    ]);
                }
            }

            $issuedAt = $data['issued_at'] ?? now();
            $issueCondition = $data['issue_condition'] ?? $asset->asset_condition;

            try {
                $assignment = AssetAssignment::create([
                    'asset_id' => $asset->id,
                    'employee_id' => $employee->id,
                    'assigned_by_user_id' => $actor->id,
                    'returned_by_user_id' => null,
                    'issued_at' => $issuedAt,
                    'returned_at' => null,
                    'issue_condition' => $issueCondition,
                    'return_condition' => null,
                    'handover_ref' => $data['handover_ref'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new BusinessConflictException('Aset sudah memiliki penugasan aktif.');
            }

            $previousLocationId = $asset->current_location_id;

            $asset->forceFill([
                'status' => 'IN_USE',
                'asset_condition' => $issueCondition,
                'current_location_id' => $targetLocationId,
            ])->save();

            AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => $assignment->id,
                'from_location_id' => $previousLocationId,
                'to_location_id' => $targetLocationId,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'ASSIGN',
                'moved_at' => $issuedAt,
                'reference_no' => $assignment->handover_ref,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->auditLogger->log(
                action: 'ASSET_ASSIGN',
                entityType: $assignment->getTable(),
                entityId: $assignment->id,
                actor: $actor,
                after: $assignment->toArray(),
            );

            return $assignment->load(['asset.item', 'employee.department', 'assignedBy']);
        });
    }
}
