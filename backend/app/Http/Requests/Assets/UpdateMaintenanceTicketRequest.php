<?php

namespace App\Http\Requests\Assets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('maintenanceTicket')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', 'string', Rule::in(['IN_PROGRESS', 'RESOLVED', 'CANCELLED'])],
            'handled_by_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'started_at' => ['nullable', 'date'],
            'resolved_at' => ['nullable', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'resolution_note' => ['nullable', 'string'],
            'asset_condition' => ['nullable', 'string', Rule::in(['GOOD', 'FAIR', 'DAMAGED'])],
        ];
    }
}
