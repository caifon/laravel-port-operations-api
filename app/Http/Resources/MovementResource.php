<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'notes' => $this->notes,
            'container' => new ContainerResource($this->whenLoaded('container')),
            'warehouse' => new WarehouseResource($this->whenLoaded('warehouse')),
            'origin_warehouse' => new WarehouseResource($this->whenLoaded('originWarehouse')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
