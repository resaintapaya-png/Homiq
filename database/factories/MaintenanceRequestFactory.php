<?php

namespace Database\Factories;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'title' => fake()->randomElement([
                'Leaking faucet in the bathroom', 'Ceiling fan is wobbling', 'No hot water in the shower',
                'Door lock is stiff', 'Light in the hallway is out', 'Window won’t close fully',
            ]),
            'description' => fake()->sentence(12),
            'priority' => MaintenancePriority::Normal,
            'status' => MaintenanceStatus::Open,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => MaintenanceStatus::InProgress, 'started_at' => now()]);
    }

    public function resolved(): static
    {
        return $this->state([
            'status' => MaintenanceStatus::Resolved,
            'started_at' => now()->subDay(),
            'resolved_at' => now(),
            'resolution_note' => 'Fixed and checked with the tenant.',
        ]);
    }

    public function urgent(): static
    {
        return $this->state(['priority' => MaintenancePriority::Urgent]);
    }
}
