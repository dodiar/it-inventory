<?php

namespace App\Http\Requests\Assets;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Asset::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('asset_tag') && is_string($this->input('asset_tag'))) {
            $merged['asset_tag'] = trim($this->input('asset_tag'));
        }

        if ($this->has('serial_number') && is_string($this->input('serial_number'))) {
            $merged['serial_number'] = trim($this->input('serial_number'));
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->whereNull('deleted_at')],
            'current_location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'asset_tag' => ['required', 'string', 'max:50', Rule::unique('assets', 'asset_tag')],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'asset_condition' => ['sometimes', 'string', Rule::in(['GOOD', 'FAIR', 'DAMAGED'])],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0'],
            'warranty_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
