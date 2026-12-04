<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'employee_id' => $this->employee_id,
            'assigned_by_user_id' => $this->assigned_by_user_id,
            'returned_by_user_id' => $this->returned_by_user_id,
            'issued_at' => $this->issued_at?->toISOString(),
            'returned_at' => $this->returned_at?->toISOString(),
            'issue_condition' => $this->issue_condition,
            'return_condition' => $this->return_condition,
            'handover_ref' => $this->handover_ref,
            'notes' => $this->notes,
            'asset' => new AssetResource($this->whenLoaded('asset')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'assigned_by' => new UserResource($this->whenLoaded('assignedBy')),
            'returned_by' => new UserResource($this->whenLoaded('returnedBy')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
