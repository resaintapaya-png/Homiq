<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use App\Enums\PaymentMethod;
use App\Http\Requests\Rooms\RoomRateRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordPayment', $this->route('bill'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            'method' => ['required', Rule::in(array_map(fn ($m) => $m->value, PaymentMethod::formOptions()))],
            'paid_at' => ['required', 'date_format:Y-m-d'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter the amount received.',
            'amount.numeric' => 'Enter the amount as a number, like 3500 or 3500.50.',
            'amount.decimal' => 'Use at most 2 decimal places.',
            'amount.min' => 'Enter an amount greater than ₱0.',
            'method.required' => 'Choose how it was paid.',
            'method.in' => 'Choose how it was paid.',
            'paid_at.required' => 'Enter the date it was paid.',
            'paid_at.date_format' => 'Enter the date it was paid.',
            'reference.max' => 'Keep the reference under 80 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => RoomRateRequest::cleanAmount($this->input('amount'))]);
    }
}
