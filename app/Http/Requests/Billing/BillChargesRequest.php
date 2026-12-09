<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use App\Http\Requests\Rooms\RoomRateRequest;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BillChargesRequest extends FormRequest
{
    private const AMOUNT = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('bill'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'electricity_amount' => self::AMOUNT,
            'water_amount' => self::AMOUNT,
            'other_amount' => self::AMOUNT,
            'other_description' => [Rule::requiredIf(fn () => is_numeric($this->input('other_amount')) && Money::cents($this->input('other_amount')) > 0), 'nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $amount = 'Enter an amount like 850 or 850.50, or leave it blank.';

        return [
            'electricity_amount.*' => $amount,
            'water_amount.*' => $amount,
            'other_amount.*' => $amount,
            'other_description.required' => 'Say what the other charge is for, like “Laundry” or “Extra key”.',
            'other_description.max' => 'Keep the description under 120 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['electricity_amount', 'water_amount', 'other_amount'] as $field) {
            $value = RoomRateRequest::cleanAmount($this->input($field));
            $clean[$field] = $value === null || $value === '' ? '0' : $value;
        }

        $this->merge($clean);
    }
}
