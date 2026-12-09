<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bill_id' => Bill::factory(),
            'amount' => fn (array $attributes) => Bill::find($attributes['bill_id'])->total_amount,
            'method' => PaymentMethod::Cash,
            'paid_at' => now()->toDateString(),
            'reference' => null,
            'received_by' => null,
            'notes' => null,
        ];
    }
}
