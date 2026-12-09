<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'full_name' => "{$first} {$last}",
            'phone' => '09'.fake()->numerify('## ### ####'),
            'email' => fake()->boolean(70) ? strtolower($first.'.'.$last).fake()->unique()->numberBetween(1, 999).'@example.com' : null,
            'home_address' => fake()->randomElement([
                'Purok 3, Brgy. Poblacion, Valencia, Bukidnon',
                '12 Rizal St., Brgy. San Isidro, Tacloban City',
                'Blk 4 Lot 9, Brgy. Bagong Silang, Lipa, Batangas',
                '27 Mabini St., Brgy. Centro, Dumaguete City',
                'Sitio Riverside, Brgy. Maligaya, Cabanatuan City',
            ]),
            'emergency_contact_name' => fake()->firstName().' '.$last,
            'emergency_contact_phone' => '09'.fake()->numerify('## ### ####'),
            'school_or_work' => fake()->randomElement(['University of Santo Tomas', 'Far Eastern University', 'BPO, Ortigas', 'Nurse, St. Luke’s', null]),
            'notes' => null,
            'user_id' => null,
        ];
    }
}
