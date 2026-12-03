<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Location::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:40', Rule::unique('locations', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'location_type' => ['required', 'string', Rule::in(['OFFICE', 'BUILDING', 'FLOOR', 'ROOM', 'WAREHOUSE'])],
            'is_stock_location' => ['sometimes', 'boolean'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
