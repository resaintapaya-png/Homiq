<?php

declare(strict_types=1);

namespace App\Http\Requests\Stays;

use App\Http\Requests\Rooms\RoomRateRequest;
use App\Models\Stay;
use Illuminate\Foundation\Http\FormRequest;

class MoveInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Stay::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'move_in_date' => ['required', 'date_format:Y-m-d'],
            'deposit_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tenant_id.required' => 'Choose the tenant who is moving in.',
            'tenant_id.exists' => 'Choose a tenant from the list.',
            'room_id.required' => 'Choose a room with a free bed.',
            'room_id.exists' => 'Choose a room from the list.',
            'move_in_date.required' => 'Enter the move-in date.',
            'move_in_date.date_format' => 'Enter the move-in date as a date, like 2026-12-01.',
            'deposit_amount.required' => 'Enter the deposit. Use 0 if no deposit was paid.',
            'deposit_amount.numeric' => 'Enter the deposit as an amount, like 3500.',
            'deposit_amount.decimal' => 'Use at most 2 decimal places for the deposit.',
            'deposit_amount.min' => 'The deposit can’t be negative.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['deposit_amount' => RoomRateRequest::cleanAmount($this->input('deposit_amount'))]);
    }
}
