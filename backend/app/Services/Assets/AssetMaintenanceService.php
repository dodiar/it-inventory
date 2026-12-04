<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Models\MaintenanceTicket;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetMaintenanceService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function openTicket(array $data, User $actor): MaintenanceTicket
    {
        return DB::transaction(function () use ($data, $actor): MaintenanceTicket {
            $asset = Asset::query()->whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();

            if ($asset->status !== 'AVAILABLE') {
                throw new BusinessConflictException("Aset berstatus {$asset->status} tidak dapat dimasukkan ke maintenance.");
            }

            if (AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('returned_at')->exists()) {
                throw new BusinessConflictException('Aset yang masih dalam penugasan aktif tidak dapat dimasukkan ke maintenance.');
            }

            if (MaintenanceTicket::query()->where('asset_id', $asset->id)->whereIn('status', ['OPEN', 'IN_PROGRESS'])->exists()) {
                throw new BusinessConflictException('Aset sudah memiliki tiket maintenance yang masih aktif.');
            }

            $reportedAt = $data['reported_at'] ?? now();
            $ticketNo = isset($data['ticket_no']) && trim((string) $data['ticket_no']) !== ''
                ? trim((string) $data['ticket_no'])
                : 'MT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

            try {
                $ticket = MaintenanceTicket::create([
                    'ticket_no' => $ticketNo,
                    'asset_id' => $asset->id,
                    'reported_by_user_id' => $actor->id,
                    'handled_by_user_id' => null,
                    'issue_description' => $data['issue_description'],
                    'status' => 'OPEN',
                    'reported_at' => $reportedAt,
                    'started_at' => null,
                    'resolved_at' => null,
                    'cost' => 0,
                    'resolution_note' => null,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new BusinessConflictException('Nomor tiket maintenance sudah digunakan.');
            }

            $asset->forceFill(['status' => 'MAINTENANCE'])->save();

            AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => null,
                'from_location_id' => $asset->current_location_id,
                'to_location_id' => $asset->current_location_id,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'MAINTENANCE_OUT',
                'moved_at' => $reportedAt,
                'reference_no' => $ticket->ticket_no,
                'notes' => $data['issue_description'],
            ]);

            $this->auditLogger->log(
                action: 'MAINTENANCE_OPEN',
                entityType: $ticket->getTable(),
                entityId: $ticket->id,
                actor: $actor,
                after: $ticket->toArray(),
            );

            return $this->loadRelations($ticket);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTicket(MaintenanceTicket $ticket, array $data, User $actor): MaintenanceTicket
    {
        return DB::transaction(function () use ($ticket, $data, $actor): MaintenanceTicket {
            $asset = Asset::query()->whereKey($ticket->asset_id)->lockForUpdate()->firstOrFail();
            $lockedTicket = MaintenanceTicket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedTicket->status, ['RESOLVED', 'CANCELLED'], true)) {
                throw new BusinessConflictException("Tiket berstatus {$lockedTicket->status} tidak dapat diubah lagi.");
            }

            $targetStatus = $data['status'] ?? $lockedTicket->status;

            if ($targetStatus === 'OPEN' && $lockedTicket->status === 'IN_PROGRESS') {
                throw new BusinessConflictException('Tiket yang sudah berstatus IN_PROGRESS tidak dapat dikembalikan ke OPEN.');
            }

            if (isset($data['handled_by_user_id'])) {
                $handler = User::query()->whereKey($data['handled_by_user_id'])->first();
                if ($handler === null || ! $handler->is_active) {
                    throw ValidationException::withMessages([
                        'handled_by_user_id' => 'Teknisi/penanggung jawab tidak ditemukan atau tidak aktif.',
                    ]);
                }
            }

            $before = $lockedTicket->toArray();

            $payload = [
                'status' => $targetStatus,
            ];

            if (array_key_exists('handled_by_user_id', $data)) {
                $payload['handled_by_user_id'] = $data['handled_by_user_id'];
            }

            if (array_key_exists('cost', $data)) {
                $payload['cost'] = $data['cost'];
            }

            if (array_key_exists('resolution_note', $data)) {
                $payload['resolution_note'] = $data['resolution_note'];
            }

            if ($targetStatus === 'IN_PROGRESS') {
                $startedAt = isset($data['started_at']) ? Carbon::parse($data['started_at']) : ($lockedTicket->started_at ?? now());
                if ($startedAt->lt($lockedTicket->reported_at)) {
                    throw ValidationException::withMessages([
                        'started_at' => 'Waktu mulai tidak boleh lebih awal dari waktu laporan.',
                    ]);
                }

                $payload['started_at'] = $startedAt;
                $payload['handled_by_user_id'] = $payload['handled_by_user_id'] ?? $lockedTicket->handled_by_user_id ?? $actor->id;
            }

            if (in_array($targetStatus, ['RESOLVED', 'CANCELLED'], true)) {
                $resolvedAt = isset($data['resolved_at']) ? Carbon::parse($data['resolved_at']) : now();
                $minBoundary = $lockedTicket->started_at ?? $lockedTicket->reported_at;

                if ($resolvedAt->lt($minBoundary)) {
                    throw ValidationException::withMessages([
                        'resolved_at' => 'Waktu selesai tidak boleh lebih awal dari waktu mulai atau laporan.',
                    ]);
                }

                $payload['resolved_at'] = $resolvedAt;

                if ($targetStatus === 'RESOLVED') {
                    $payload['handled_by_user_id'] = $payload['handled_by_user_id'] ?? $lockedTicket->handled_by_user_id ?? $actor->id;
                }

                $assetUpdate = ['status' => 'AVAILABLE'];
                if ($targetStatus === 'RESOLVED' && ! empty($data['asset_condition'])) {
                    $assetUpdate['asset_condition'] = $data['asset_condition'];
                }

                $asset->forceFill($assetUpdate)->save();

                AssetMovement::create([
                    'asset_id' => $asset->id,
                    'assignment_id' => null,
                    'from_location_id' => $asset->current_location_id,
                    'to_location_id' => $asset->current_location_id,
                    'created_by_user_id' => $actor->id,
                    'movement_type' => 'MAINTENANCE_IN',
                    'moved_at' => $resolvedAt,
                    'reference_no' => $lockedTicket->ticket_no,
                    'notes' => $data['resolution_note'] ?? "Tiket maintenance {$targetStatus}",
                ]);
            }

            $lockedTicket->update($payload);

            $this->auditLogger->log(
                action: 'MAINTENANCE_UPDATE',
                entityType: $lockedTicket->getTable(),
                entityId: $lockedTicket->id,
                actor: $actor,
                before: $before,
                after: $lockedTicket->toArray(),
            );

            return $this->loadRelations($lockedTicket);
        });
    }

    public function trashTicket(MaintenanceTicket $ticket, User $actor): void
    {
        DB::transaction(function () use ($ticket, $actor): void {
            $asset = Asset::query()->whereKey($ticket->asset_id)->lockForUpdate()->firstOrFail();
            $lockedTicket = MaintenanceTicket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status !== 'OPEN' || $lockedTicket->started_at !== null) {
                throw new BusinessConflictException('Hanya tiket berstatus OPEN yang belum diproses yang dapat dihapus.');
            }

            $before = $lockedTicket->toArray();
            $lockedTicket->delete();

            if ($asset->status === 'MAINTENANCE') {
                $asset->forceFill(['status' => 'AVAILABLE'])->save();

                AssetMovement::create([
                    'asset_id' => $asset->id,
                    'assignment_id' => null,
                    'from_location_id' => $asset->current_location_id,
                    'to_location_id' => $asset->current_location_id,
                    'created_by_user_id' => $actor->id,
                    'movement_type' => 'MAINTENANCE_IN',
                    'moved_at' => now(),
                    'reference_no' => $lockedTicket->ticket_no,
                    'notes' => 'Tiket maintenance dipindahkan ke Trash',
                ]);
            }

            $this->auditLogger->log(
                action: 'SOFT_DELETE',
                entityType: $lockedTicket->getTable(),
                entityId: $lockedTicket->id,
                actor: $actor,
                before: $before,
            );
        });
    }

    public function restoreTicket(int $id, User $actor): MaintenanceTicket
    {
        return DB::transaction(function () use ($id, $actor): MaintenanceTicket {
            $ticketMeta = MaintenanceTicket::onlyTrashed()->whereKey($id)->firstOrFail(['id', 'asset_id']);
            $asset = Asset::withTrashed()->whereKey($ticketMeta->asset_id)->lockForUpdate()->firstOrFail();
            $lockedTicket = MaintenanceTicket::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($asset->trashed() || $asset->status === 'RETIRED') {
                throw new BusinessConflictException('Tiket tidak dapat dipulihkan karena aset sudah dihapus atau berstatus RETIRED.');
            }

            if ($asset->status !== 'AVAILABLE') {
                throw new BusinessConflictException("Tiket tidak dapat dipulihkan karena aset sedang berstatus {$asset->status}.");
            }

            if (AssetAssignment::query()->where('asset_id', $asset->id)->whereNull('returned_at')->exists()) {
                throw new BusinessConflictException('Tiket tidak dapat dipulihkan karena aset sedang dalam penugasan aktif.');
            }

            if (MaintenanceTicket::query()->where('asset_id', $asset->id)->whereIn('status', ['OPEN', 'IN_PROGRESS'])->exists()) {
                throw new BusinessConflictException('Tiket tidak dapat dipulihkan karena aset sudah memiliki tiket maintenance aktif.');
            }

            $lockedTicket->restore();
            $asset->forceFill(['status' => 'MAINTENANCE'])->save();

            AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => null,
                'from_location_id' => $asset->current_location_id,
                'to_location_id' => $asset->current_location_id,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'MAINTENANCE_OUT',
                'moved_at' => now(),
                'reference_no' => $lockedTicket->ticket_no,
                'notes' => 'Tiket maintenance dipulihkan dari Trash',
            ]);

            $this->auditLogger->log(
                action: 'RESTORE',
                entityType: $lockedTicket->getTable(),
                entityId: $lockedTicket->id,
                actor: $actor,
                after: $lockedTicket->toArray(),
            );

            return $this->loadRelations($lockedTicket);
        });
    }

    private function loadRelations(MaintenanceTicket $ticket): MaintenanceTicket
    {
        return $ticket->load([
            'asset' => fn ($q) => $q->withTrashed()->with(['item' => fn ($iq) => $iq->withTrashed()]),
            'reportedBy' => fn ($q) => $q->withTrashed(),
            'handledBy' => fn ($q) => $q->withTrashed(),
        ]);
    }
}
