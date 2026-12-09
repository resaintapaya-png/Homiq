<?php

declare(strict_types=1);

namespace App\Http\Requests\Stays;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('transfer', $this->route('stay'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'transfer_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_id.required' => 'Choose the room they are moving to.',
            'room_id.exists' => 'Choose a room from the list.',
            'transfer_date.required' => 'Enter the transfer date.',
            'transfer_date.date_format' => 'Enter the transfer date as a date, like 2026-12-01.',
        ];
    }
}
