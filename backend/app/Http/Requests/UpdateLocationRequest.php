<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('location')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $locationId = $this->route('location')?->id;

        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'code' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('locations', 'code')->ignore($locationId)],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'location_type' => ['sometimes', 'required', 'string', Rule::in(['OFFICE', 'BUILDING', 'FLOOR', 'ROOM', 'WAREHOUSE'])],
            'is_stock_location' => ['sometimes', 'boolean'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
