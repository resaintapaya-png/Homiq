<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;

class GenerateBillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generate', Bill::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['period' => ['required', 'date_format:Y-m']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.required' => 'Choose the month to bill.',
            'period.date_format' => 'Choose the month to bill.',
        ];
    }
}
