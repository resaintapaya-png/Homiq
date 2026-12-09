<?php

declare(strict_types=1);

namespace App\Http\Requests\Stays;

use App\Enums\DepositStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('moveOut', $this->route('stay'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'move_out_date' => ['required', 'date_format:Y-m-d'],
            'deposit_status' => ['required', Rule::in(array_map(fn ($s) => $s->value, DepositStatus::moveOutOptions()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'move_out_date.required' => 'Enter the move-out date.',
            'move_out_date.date_format' => 'Enter the move-out date as a date, like 2026-12-01.',
            'deposit_status.required' => 'Choose what happens to the deposit.',
            'deposit_status.in' => 'Choose what happens to the deposit.',
        ];
    }
}
