<?php

namespace App\Http\Requests\Assets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('asset')) ?? false;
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
     * Metadata-only update: status and current_location_id are excluded intentionally.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $assetId = $this->route('asset')?->id;

        return [
            'asset_tag' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('assets', 'asset_tag')->ignore($assetId)],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'asset_condition' => ['sometimes', 'required', 'string', Rule::in(['GOOD', 'FAIR', 'DAMAGED'])],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0'],
            'warranty_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
