<?php

namespace App\Http\Requests\Assets;

use App\Models\MaintenanceTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', MaintenanceTicket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'ticket_no' => ['nullable', 'string', 'max:50'],
            'issue_description' => ['required', 'string'],
            'reported_at' => ['nullable', 'date'],
        ];
    }
}
