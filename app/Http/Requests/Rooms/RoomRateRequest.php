<?php

declare(strict_types=1);

namespace App\Http\Requests\Rooms;

use Illuminate\Foundation\Http\FormRequest;

class RoomRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeRate', $this->route('room'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['monthly_rate' => self::rateRules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::rateMessages();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['monthly_rate' => self::cleanAmount($this->input('monthly_rate'))]);
    }

    /**
     * @return list<string>
     */
    public static function rateRules(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999.99'];
    }

    /**
     * @return array<string, string>
     */
    public static function rateMessages(): array
    {
        return [
            'monthly_rate.required' => 'Enter the monthly rate per bed.',
            'monthly_rate.numeric' => 'Enter the rate as an amount, like 3500 or 3500.00.',
            'monthly_rate.decimal' => 'Use at most 2 decimal places for the rate.',
            'monthly_rate.min' => 'The rate must be more than ₱0.',
            'monthly_rate.max' => 'The rate is too large.',
        ];
    }

    /** Accepts "3,500.00" or "₱3500" as typed. */
    public static function cleanAmount(mixed $value): mixed
    {
        return is_string($value) ? str_replace([',', '₱', ' '], '', $value) : $value;
    }
}
