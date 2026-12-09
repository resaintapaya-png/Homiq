<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenants;

use Illuminate\Foundation\Http\FormRequest;

class TenantLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageLogin', $this->route('tenant'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'login_email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login_email.required' => 'Enter the email the tenant will sign in with.',
            'login_email.email' => 'Enter a valid email address, like name@example.com.',
            'login_email.unique' => 'This email is already used by another login.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['login_email' => strtolower(trim((string) $this->input('login_email')))]);
    }
}
