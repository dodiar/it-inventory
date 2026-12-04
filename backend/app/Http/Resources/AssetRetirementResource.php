<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetRetirementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'approved_by_user_id' => $this->approved_by_user_id,
            'recorded_by_user_id' => $this->recorded_by_user_id,
            'retirement_type' => $this->retirement_type,
            'reason' => $this->reason,
            'reference_no' => $this->reference_no,
            'effective_at' => $this->effective_at?->toISOString(),
            'notes' => $this->notes,
            'asset' => new AssetResource($this->whenLoaded('asset')),
            'approved_by' => new UserResource($this->whenLoaded('approvedBy')),
            'recorded_by' => new UserResource($this->whenLoaded('recordedBy')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
