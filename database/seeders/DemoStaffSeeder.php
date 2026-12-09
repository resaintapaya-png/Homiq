<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Demo sign-in accounts (password: "password"). Local and testing only.
 */
class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo seeders only run in local or testing environments.');
        }

        $accounts = [
            ['email' => 'admin@homiq.test', 'name' => 'Marivic Santos', 'role' => UserRole::Admin],
            ['email' => 'staff@homiq.test', 'name' => 'Jomar Dela Cruz', 'role' => UserRole::Staff],
            // Linked to a tenant record with a current stay in later milestones (M2, M7).
            ['email' => 'tenant@homiq.test', 'name' => 'Andrea Villanueva', 'role' => UserRole::Tenant],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
