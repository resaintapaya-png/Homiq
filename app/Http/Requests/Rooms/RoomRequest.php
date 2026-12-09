<?php

declare(strict_types=1);

namespace App\Http\Requests\Rooms;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and edit a room. The rate is set on create; afterwards only an admin changes it.
 */
class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room
            ? $this->user()->can('update', $room)
            : $this->user()->can('create', Room::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $room = $this->route('room');

        $rules = [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('rooms', 'code')->ignore($room)],
            'name' => ['nullable', 'string', 'max:80'],
            'floor' => ['required', 'integer', 'min:0', 'max:99'],
            'capacity' => ['required', 'integer', 'min:1', 'max:12'],
            'amenities' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if (! $room instanceof Room) {
            $rules['monthly_rate'] = RoomRateRequest::rateRules();
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter a room code, like 101.',
            'code.unique' => 'Another room already uses this code.',
            'code.regex' => 'Use only letters, numbers and dashes in the room code.',
            'floor.required' => 'Enter the floor number. Use 0 for the ground floor.',
            'capacity.required' => 'Enter how many beds the room has.',
            'capacity.min' => 'A room needs at least 1 bed.',
            'capacity.max' => 'A room can have at most 12 beds.',
            ...RoomRateRequest::rateMessages(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'monthly_rate' => RoomRateRequest::cleanAmount($this->input('monthly_rate')),
        ]);
    }
}
