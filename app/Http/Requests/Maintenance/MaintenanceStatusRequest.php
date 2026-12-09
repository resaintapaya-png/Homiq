<?php

declare(strict_types=1);

namespace App\Http\Requests\Maintenance;

use App\Enums\MaintenanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaintenanceStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('maintenanceRequest'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([MaintenanceStatus::InProgress->value, MaintenanceStatus::Resolved->value])],
            'resolution_note' => ['nullable', 'required_if:status,resolved', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.*' => 'Choose what to do with the request.',
            'resolution_note.required_if' => 'Say what was done before marking it resolved.',
            'resolution_note.max' => 'Keep the note under 2,000 characters.',
        ];
    }
}
