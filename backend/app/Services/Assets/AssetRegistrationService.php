<?php

namespace App\Services\Assets;

use App\Exceptions\BusinessConflictException;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetRegistrationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, User $actor): Asset
    {
        return DB::transaction(function () use ($data, $actor): Asset {
            $item = Item::query()->whereKey($data['item_id'])->first();

            if ($item === null || ! $item->is_active) {
                throw ValidationException::withMessages([
                    'item_id' => 'Item tidak ditemukan atau tidak aktif.',
                ]);
            }

            if ($item->tracking_mode !== 'SERIALIZED') {
                throw new BusinessConflictException('Item bertipe QUANTITY tidak dapat diregistrasikan sebagai unit aset.');
            }

            $locationId = isset($data['current_location_id']) ? (int) $data['current_location_id'] : null;
            if ($locationId !== null) {
                $location = Location::query()->whereKey($locationId)->first();
                if ($location === null || ! $location->is_active) {
                    throw ValidationException::withMessages([
                        'current_location_id' => 'Lokasi tidak ditemukan atau tidak aktif.',
                    ]);
                }
            }

            $serial = $this->normalizeSerial($data['serial_number'] ?? null);
            if ($serial !== null) {
                $duplicateSerial = Asset::withTrashed()
                    ->where('item_id', $item->id)
                    ->where('serial_number', $serial)
                    ->exists();

                if ($duplicateSerial) {
                    throw ValidationException::withMessages([
                        'serial_number' => 'Serial number sudah terdaftar untuk item ini.',
                    ]);
                }
            }

            try {
                $asset = Asset::create([
                    'item_id' => $item->id,
                    'current_location_id' => $locationId,
                    'registered_by_user_id' => $actor->id,
                    'asset_tag' => trim((string) $data['asset_tag']),
                    'serial_number' => $serial,
                    'status' => 'AVAILABLE',
                    'asset_condition' => $data['asset_condition'] ?? 'GOOD',
                    'acquisition_date' => $data['acquisition_date'] ?? null,
                    'acquisition_cost' => $data['acquisition_cost'] ?? null,
                    'warranty_until' => $data['warranty_until'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new BusinessConflictException('Asset tag atau serial number sudah terdaftar.');
            }

            AssetMovement::create([
                'asset_id' => $asset->id,
                'assignment_id' => null,
                'from_location_id' => null,
                'to_location_id' => $locationId,
                'created_by_user_id' => $actor->id,
                'movement_type' => 'REGISTER',
                'moved_at' => now(),
                'reference_no' => $asset->asset_tag,
                'notes' => 'Registrasi aset baru',
            ]);

            $this->auditLogger->log(
                action: 'ASSET_REGISTER',
                entityType: $asset->getTable(),
                entityId: $asset->id,
                actor: $actor,
                after: $asset->toArray(),
            );

            return $asset->load(['item.category', 'item.unit', 'currentLocation', 'registeredBy']);
        });
    }

    /**
     * Update metadata only (status and current_location_id are managed via lifecycle services).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMetadata(Asset $asset, array $data, User $actor): Asset
    {
        return DB::transaction(function () use ($asset, $data, $actor): Asset {
            $locked = Asset::query()->whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'RETIRED') {
                throw new BusinessConflictException('Aset berstatus RETIRED tidak dapat diubah.');
            }

            if (array_key_exists('asset_tag', $data)) {
                $data['asset_tag'] = trim((string) $data['asset_tag']);
            }

            if (array_key_exists('serial_number', $data)) {
                $serial = $this->normalizeSerial($data['serial_number']);
                $data['serial_number'] = $serial;

                if ($serial !== null) {
                    $duplicateSerial = Asset::withTrashed()
                        ->where('item_id', $locked->item_id)
                        ->where('serial_number', $serial)
                        ->where('id', '!=', $locked->id)
                        ->exists();

                    if ($duplicateSerial) {
                        throw ValidationException::withMessages([
                            'serial_number' => 'Serial number sudah terdaftar untuk item ini.',
                        ]);
                    }
                }
            }

            $before = $locked->toArray();

            try {
                $locked->update($data);
            } catch (UniqueConstraintViolationException) {
                throw new BusinessConflictException('Asset tag atau serial number sudah terdaftar.');
            }

            $this->auditLogger->log(
                action: 'UPDATE',
                entityType: $locked->getTable(),
                entityId: $locked->id,
                actor: $actor,
                before: $before,
                after: $locked->toArray(),
            );

            return $locked->load(['item.category', 'item.unit', 'currentLocation', 'registeredBy']);
        });
    }

    private function normalizeSerial(mixed $serial): ?string
    {
        if ($serial === null) {
            return null;
        }

        $trimmed = trim((string) $serial);

        return $trimmed === '' ? null : $trimmed;
    }
}
