<?php

declare(strict_types=1);

namespace App\Http\Requests\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CollectionsReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaffMember();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.date_format' => 'Enter the start date as a date.',
            'to.date_format' => 'Enter the end date as a date.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->from()->diffInDays($this->to()) > 366) {
                $validator->errors()->add('to', 'Choose a range of a year or less.');
            }
        }];
    }

    /** Defaults to the first of this month. */
    public function from(): CarbonImmutable
    {
        return filled($this->input('from')) ? CarbonImmutable::parse($this->input('from')) : CarbonImmutable::today()->startOfMonth();
    }

    /** Defaults to today. */
    public function to(): CarbonImmutable
    {
        return filled($this->input('to')) ? CarbonImmutable::parse($this->input('to')) : CarbonImmutable::today();
    }
}
