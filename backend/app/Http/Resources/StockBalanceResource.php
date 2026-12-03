<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockBalanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_id' => $this->item_id,
            'location_id' => $this->location_id,
            'quantity' => $this->quantity,
            'min_quantity' => $this->min_quantity,
            'is_below_min' => bccomp((string) $this->quantity, (string) $this->min_quantity, 3) <= 0,
            'item' => new ItemResource($this->whenLoaded('item')),
            'location' => new LocationResource($this->whenLoaded('location')),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
