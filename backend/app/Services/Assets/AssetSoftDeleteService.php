<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class AssetSoftDeleteService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function trash(Asset $asset, User $actor): void
    {
        DB::transaction(function () use ($asset, $actor): void {
            $locked = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();

            $hasOperationalHistory = $locked->status !== 'AVAILABLE'
                || $locked->assignments()->exists()
                || $locked->maintenanceTickets()->withTrashed()->exists()
                || $locked->retirement()->exists()
                || $locked->movements()->where('movement_type', '!=', 'REGISTER')->exists();

            if ($hasOperationalHistory) {
                throw new BusinessConflictException(
                    'Aset yang sudah memiliki riwayat operasional tidak dapat dihapus; gunakan prosedur retirement.'
                );
            }

            $before = $locked->toArray();
            $locked->delete();

            $this->auditLogger->log(
                action: 'SOFT_DELETE',
                entityType: $locked->getTable(),
                entityId: $locked->id,
                actor: $actor,
                before: $before,
            );
        });
    }

    public function restore(int $id, User $actor): Asset
    {
        return DB::transaction(function () use ($id, $actor): Asset {
            $asset = Asset::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();

            if (! Item::query()->whereKey($asset->item_id)->exists()) {
                throw new BusinessConflictException('Master item aset ini masih berada di Trash.');
            }

            if ($asset->current_location_id !== null && ! Location::query()->whereKey($asset->current_location_id)->exists()) {
                throw new BusinessConflictException('Lokasi aset ini masih berada di Trash.');
            }

            $asset->restore();

            $this->auditLogger->log(
                action: 'RESTORE',
                entityType: $asset->getTable(),
                entityId: $asset->id,
                actor: $actor,
                after: $asset->toArray(),
            );

            return $asset->load(['item.category', 'item.unit', 'currentLocation', 'registeredBy']);
        });
    }
}
