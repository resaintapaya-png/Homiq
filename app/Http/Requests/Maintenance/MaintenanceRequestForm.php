<?php

declare(strict_types=1);

namespace App\Http\Requests\Maintenance;

use App\Enums\MaintenancePriority;
use App\Models\MaintenanceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** New maintenance request, from a tenant (their own room) or from staff (any room). */
class MaintenanceRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MaintenanceRequest::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', Rule::enum(MaintenancePriority::class)],
        ];

        if ($this->user()->isStaffMember()) {
            $rules['room_id'] = ['required', 'integer', 'exists:rooms,id'];
            $rules['tenant_id'] = ['nullable', 'integer', 'exists:tenants,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Say in a few words what the problem is.',
            'title.max' => 'Keep it under 120 characters; add details below.',
            'description.max' => 'Keep the details under 2,000 characters.',
            'priority.required' => 'Choose how urgent it is.',
            'priority.enum' => 'Choose how urgent it is.',
            'room_id.required' => 'Choose the room.',
            'room_id.exists' => 'Choose the room.',
            'tenant_id.exists' => 'Choose a tenant from the list, or leave it blank.',
        ];
    }
}
