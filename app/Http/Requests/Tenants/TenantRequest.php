<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenants;

use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;

class TenantRequest extends FormRequest
{
    private const PHONE = 'regex:/^\+?[0-9][0-9 -]{6,18}$/';

    public function authorize(): bool
    {
        $tenant = $this->route('tenant');

        return $tenant instanceof Tenant
            ? $this->user()->can('update', $tenant)
            : $this->user()->can('create', Tenant::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', self::PHONE],
            'email' => ['nullable', 'email', 'max:255'],
            'home_address' => ['required', 'string', 'max:255'],
            'emergency_contact_name' => ['required', 'string', 'max:120'],
            'emergency_contact_phone' => ['required', 'string', self::PHONE],
            'school_or_work' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Enter the tenant’s full name.',
            'phone.required' => 'Enter a mobile number, like 0917 123 4567.',
            'phone.regex' => 'Enter a valid phone number, like 0917 123 4567.',
            'email.email' => 'Enter a valid email address, like name@example.com.',
            'home_address.required' => 'Enter the tenant’s home address.',
            'emergency_contact_name.required' => 'Enter who to call in an emergency.',
            'emergency_contact_phone.required' => 'Enter the emergency contact’s number.',
            'emergency_contact_phone.regex' => 'Enter a valid phone number, like 0917 123 4567.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->only(array_keys($this->rules())))
            ->map(fn ($value) => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value)
            ->all());
    }
}
