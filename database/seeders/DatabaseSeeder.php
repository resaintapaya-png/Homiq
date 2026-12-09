<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo data is only seeded in local or testing environments. Nothing was seeded.');

            return;
        }

        $this->call([
            DemoStaffSeeder::class,
            DemoResidenceSeeder::class,
        ]);
    }
}
