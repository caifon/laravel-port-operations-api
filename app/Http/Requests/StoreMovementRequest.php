<?php

namespace App\Http\Requests;

use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'container_id' => ['required', 'integer', 'exists:containers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'origin_warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id', 'different:warehouse_id'],
            'type' => ['required', Rule::enum(MovementType::class)],
            'started_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
