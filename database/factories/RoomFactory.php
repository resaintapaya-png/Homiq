<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        $floor = fake()->numberBetween(1, 3);

        return [
            'code' => (string) ($floor * 100 + fake()->unique()->numberBetween(1, 99)),
            'name' => null,
            'floor' => $floor,
            'capacity' => fake()->randomElement([1, 2, 2, 4]),
            'monthly_rate' => fake()->randomElement([2800, 3200, 3500, 4000, 4500, 6500]),
            'status' => RoomStatus::Open,
            'amenities' => fake()->randomElement(['Aircon, own CR', 'Electric fan, shared CR', 'Aircon, study desk, own CR', null]),
            'notes' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => RoomStatus::Closed]);
    }

    public function capacity(int $beds): static
    {
        return $this->state(fn () => ['capacity' => $beds]);
    }
}
