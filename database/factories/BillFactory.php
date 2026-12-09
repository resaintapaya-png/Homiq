<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\Stay;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    public function definition(): array
    {
        $period = now()->startOfMonth();

        return [
            'stay_id' => Stay::factory(),
            'tenant_id' => fn (array $attributes) => Stay::find($attributes['stay_id'])->tenant_id,
            'period' => $period->toDateString(),
            'due_date' => $period->copy()->day(config('homiq.bill_due_day'))->toDateString(),
            'rent_amount' => fn (array $attributes) => Stay::find($attributes['stay_id'])->monthly_rate,
            'electricity_amount' => 0,
            'water_amount' => 0,
            'other_amount' => 0,
            'other_description' => null,
            'total_amount' => fn (array $attributes) => number_format((
                Money::cents($attributes['rent_amount']) + Money::cents($attributes['electricity_amount'])
                + Money::cents($attributes['water_amount']) + Money::cents($attributes['other_amount'])
            ) / 100, 2, '.', ''),
            'notes' => null,
            'created_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Bill $bill) {
            $bill->updateQuietly(['number' => sprintf('INV-%06d', $bill->id)]);
        });
    }

    /** First day of the given month, e.g. forPeriod(now()->subMonth()). */
    public function forPeriod(\DateTimeInterface $month): static
    {
        $period = CarbonImmutable::instance($month)->startOfMonth();

        return $this->state(fn () => [
            'period' => $period->toDateString(),
            'due_date' => $period->day(config('homiq.bill_due_day'))->toDateString(),
        ]);
    }

    public function overdue(): static
    {
        return $this->forPeriod(now()->subMonth());
    }
}
