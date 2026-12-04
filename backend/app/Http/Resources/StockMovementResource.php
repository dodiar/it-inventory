<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'movement_no' => $this->movement_no,
            'movement_type' => $this->movement_type,
            'item_id' => $this->item_id,
            'from_location_id' => $this->from_location_id,
            'to_location_id' => $this->to_location_id,
            'employee_id' => $this->employee_id,
            'created_by_user_id' => $this->created_by_user_id,
            'reversal_of_movement_id' => $this->reversal_of_movement_id,
            'is_reversed' => $this->when(array_key_exists('reversal_exists', $this->getAttributes()), fn () => (bool) $this->reversal_exists),
            'quantity' => $this->quantity,
            'reference_no' => $this->reference_no,
            'notes' => $this->notes,
            'occurred_at' => $this->occurred_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'item' => new ItemResource($this->whenLoaded('item')),
            'source_location' => new LocationResource($this->whenLoaded('sourceLocation')),
            'destination_location' => new LocationResource($this->whenLoaded('destinationLocation')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'created_by' => new UserResource($this->whenLoaded('createdBy')),
            'reversal_of' => new self($this->whenLoaded('reversalOf')),
        ];
    }
}
