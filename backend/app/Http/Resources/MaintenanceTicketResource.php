<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_no' => $this->ticket_no,
            'asset_id' => $this->asset_id,
            'reported_by_user_id' => $this->reported_by_user_id,
            'handled_by_user_id' => $this->handled_by_user_id,
            'issue_description' => $this->issue_description,
            'status' => $this->status,
            'reported_at' => $this->reported_at?->toISOString(),
            'started_at' => $this->started_at?->toISOString(),
            'resolved_at' => $this->resolved_at?->toISOString(),
            'cost' => $this->cost,
            'resolution_note' => $this->resolution_note,
            'asset' => new AssetResource($this->whenLoaded('asset')),
            'reported_by' => new UserResource($this->whenLoaded('reportedBy')),
            'handled_by' => new UserResource($this->whenLoaded('handledBy')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}
