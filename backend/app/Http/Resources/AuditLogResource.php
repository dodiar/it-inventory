<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'actor_user_id' => $this->actor_user_id,
            'action' => $this->action,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'before_data' => $this->before_data,
            'after_data' => $this->after_data,
            'ip_address' => $this->ip_address,
            'actor' => new UserResource($this->whenLoaded('actor')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
