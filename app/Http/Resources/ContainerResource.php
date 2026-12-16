<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContainerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'type' => $this->type,
            'status' => $this->status->value,
            'gross_weight_kg' => $this->gross_weight_kg,
            'client' => new ClientResource($this->whenLoaded('client')),
            'warehouse' => new WarehouseResource($this->whenLoaded('warehouse')),
            'open_movement' => new MovementResource($this->whenLoaded('openMovement')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
