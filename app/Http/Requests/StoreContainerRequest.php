<?php

namespace App\Http\Requests;

use App\Enums\ContainerStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'code' => ['required', 'string', 'size:11', 'regex:/^[A-Z]{4}[0-9]{7}$/', 'unique:containers,code'],
            'type' => ['required', Rule::in(['20ft', '40ft', '40hc', 'reefer'])],
            'status' => ['sometimes', Rule::enum(ContainerStatus::class)],
            'gross_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:60000'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'O código do contêiner deve seguir o formato ISO 6346: 4 letras maiúsculas seguidas de 7 dígitos (ex.: MSCU1234567).',
            'code.unique' => 'Já existe um contêiner com este código.',
        ];
    }
}
