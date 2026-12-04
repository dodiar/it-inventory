<?php

namespace App\Http\Requests\Assets;

use App\Models\AssetRetirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRetirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AssetRetirement::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'approved_by_user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'retirement_type' => ['required', 'string', Rule::in(['DISPOSED', 'SCRAPPED', 'DONATED', 'LOST'])],
            'reason' => ['required', 'string'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'effective_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
