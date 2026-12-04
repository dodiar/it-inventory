<?php

namespace App\Http\Requests\Assets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnAssetAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('returnAsset', $this->route('assignment')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to_location_id' => ['required', 'integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'return_condition' => ['required', 'string', Rule::in(['GOOD', 'FAIR', 'DAMAGED'])],
            'returned_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
