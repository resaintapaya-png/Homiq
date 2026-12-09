<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Create (with a password) or edit a staff or admin account. */
class StaffAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('user');

        return $account instanceof User
            ? $this->user()->can('update', $account)
            : $this->user()->can('create', User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $account = $this->route('user');

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($account?->id)],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Staff->value])],
        ];

        if (! $account) {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter their name.',
            'email.required' => 'Enter their email address.',
            'email.email' => 'Enter a valid email address, like name@example.com.',
            'email.unique' => 'Another account already uses this email address.',
            'role.*' => 'Choose Admin or Staff.',
            'password.required' => 'Set a password for them to sign in with.',
            'password.confirmed' => 'The two passwords don’t match.',
            'password.min' => 'Use at least 8 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }
}
