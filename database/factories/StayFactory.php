<?php

namespace Database\Factories;

use App\Enums\DepositStatus;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stay>
 */
class StayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'room_id' => Room::factory(),
            'move_in_date' => now()->subMonths(fake()->numberBetween(1, 10))->startOfMonth()->toDateString(),
            'move_out_date' => null,
            'monthly_rate' => fn (array $attributes) => Room::find($attributes['room_id'])?->monthly_rate ?? 3500,
            'deposit_amount' => fn (array $attributes) => Room::find($attributes['room_id'])?->monthly_rate ?? 3500,
            'deposit_status' => DepositStatus::Held,
            'notes' => null,
        ];
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'move_in_date' => now()->subMonths(14)->toDateString(),
            'move_out_date' => now()->subMonths(2)->toDateString(),
            'deposit_status' => DepositStatus::Refunded,
        ]);
    }
}
