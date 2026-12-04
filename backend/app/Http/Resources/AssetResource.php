<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'current_location_id' => $this->current_location_id,
            'registered_by_user_id' => $this->registered_by_user_id,
            'asset_tag' => $this->asset_tag,
            'serial_number' => $this->serial_number,
            'status' => $this->status,
            'asset_condition' => $this->asset_condition,
            'acquisition_date' => $this->acquisition_date?->toDateString(),
            'acquisition_cost' => $this->acquisition_cost,
            'warranty_until' => $this->warranty_until?->toDateString(),
            'notes' => $this->notes,
            'item' => new ItemResource($this->whenLoaded('item')),
            'current_location' => new LocationResource($this->whenLoaded('currentLocation')),
            'registered_by' => new UserResource($this->whenLoaded('registeredBy')),
            'active_assignment' => new AssetAssignmentResource($this->whenLoaded('activeAssignment')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
