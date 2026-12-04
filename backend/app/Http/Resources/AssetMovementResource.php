<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'assignment_id' => $this->assignment_id,
            'from_location_id' => $this->from_location_id,
            'to_location_id' => $this->to_location_id,
            'created_by_user_id' => $this->created_by_user_id,
            'movement_type' => $this->movement_type,
            'moved_at' => $this->moved_at?->toISOString(),
            'reference_no' => $this->reference_no,
            'notes' => $this->notes,
            'asset' => new AssetResource($this->whenLoaded('asset')),
            'assignment' => new AssetAssignmentResource($this->whenLoaded('assignment')),
            'from_location' => new LocationResource($this->whenLoaded('fromLocation')),
            'to_location' => new LocationResource($this->whenLoaded('toLocation')),
            'created_by' => new UserResource($this->whenLoaded('createdBy')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
