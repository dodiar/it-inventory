<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('unit')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unitId = $this->route('unit')?->id;

        return [
            'code' => ['sometimes', 'required', 'string', 'max:15', Rule::unique('units', 'code')->ignore($unitId)],
            'name' => ['sometimes', 'required', 'string', 'max:50'],
            'symbol' => ['sometimes', 'required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
