<?php

namespace App\Http\Requests;

use App\Enums\ContainerStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $containerId = $this->route('container')?->id;

        return [
            'client_id' => ['sometimes', 'integer', 'exists:clients,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'code' => [
                'sometimes', 'string', 'size:11', 'regex:/^[A-Z]{4}[0-9]{7}$/',
                Rule::unique('containers', 'code')->ignore($containerId),
            ],
            'type' => ['sometimes', Rule::in(['20ft', '40ft', '40hc', 'reefer'])],
            'status' => ['sometimes', Rule::enum(ContainerStatus::class)],
            'gross_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:60000'],
        ];
    }
}
