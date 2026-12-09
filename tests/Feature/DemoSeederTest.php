<?php

namespace Tests\Feature;

use App\Enums\MaintenanceStatus;
use App\Enums\UserRole;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_are_seeded_with_their_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expected = [
            'admin@homiq.test' => UserRole::Admin,
            'staff@homiq.test' => UserRole::Staff,
            'tenant@homiq.test' => UserRole::Tenant,
        ];

        foreach ($expected as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@homiq.test')->count());
        $this->assertSame(12, Room::count());
        $this->assertSame(31, Tenant::count());
    }

    public function test_demo_residence_is_realistic_and_consistent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Room::query()->closed()->count());
        $this->assertGreaterThanOrEqual(20, Tenant::query()->current()->count());
        $this->assertGreaterThanOrEqual(5, Tenant::query()->former()->count());
        $this->assertGreaterThan(0, Bill::query()->overdue()->count());
        $this->assertGreaterThan(0, Bill::query()->partial()->count());
        $this->assertSame(0, Payment::whereDate('paid_at', '>', today())->count());

        // No room holds more tenants than beds, and nobody has two current stays.
        foreach (Room::query()->withOccupancy()->get() as $room) {
            $this->assertLessThanOrEqual($room->capacity, $room->occupied_beds, "Room {$room->code}");
        }
        $this->assertSame(Stay::query()->current()->count(), Stay::query()->current()->distinct()->count('tenant_id'));

        // No bill is overpaid.
        foreach (Bill::query()->withPaid()->get() as $bill) {
            $this->assertGreaterThanOrEqual(0, $bill->balanceCents(), $bill->number);
        }

        foreach (MaintenanceStatus::cases() as $status) {
            $this->assertTrue(MaintenanceRequest::query()->withStatus($status)->exists(), $status->label());
        }
    }

    public function test_demo_tenant_has_the_described_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = User::where('email', 'tenant@homiq.test')->sole()->tenant;
        $this->assertNotNull($tenant->currentStay);

        $statuses = $tenant->bills()->withPaid()->get()->countBy(fn (Bill $b) => $b->paymentStatus()->value);
        $this->assertGreaterThanOrEqual(3, $statuses['paid'] ?? 0);
        $this->assertSame(1, $statuses['partial'] ?? 0);
        $this->assertSame(1, $statuses['unpaid'] ?? 0);
        $this->assertSame(1, $tenant->maintenanceRequests()->withStatus(MaintenanceStatus::Open)->count());

        $this->post('/login', ['email' => 'tenant@homiq.test', 'password' => 'password'])->assertRedirect(route('portal.home'));
        $this->get('/portal')->assertOk()->assertSee('Room '.$tenant->currentStay->room->code);
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        (new DemoStaffSeeder)->run();
    }

    public function test_database_seeder_seeds_nothing_in_production(): void
    {
        $this->app['env'] = 'production';

        (new DatabaseSeeder)->run();

        $this->assertSame(0, User::count());
    }

    /** @return array<string, array{string}> */
    public static function awkwardDays(): array
    {
        return [
            'first of a month' => ['2027-03-01 08:00'],
            'just before the due day' => ['2027-01-04 08:00'],
            'end of a short month' => ['2027-02-28 20:00'],
            'leap day' => ['2028-02-29 12:00'],
            'end of a long month' => ['2027-07-31 18:00'],
        ];
    }

    #[DataProvider('awkwardDays')]
    public function test_demo_data_seeds_cleanly_on_any_day(string $now): void
    {
        $this->travelTo(CarbonImmutable::parse($now));

        $this->seed(DatabaseSeeder::class);

        $tenant = User::where('email', 'tenant@homiq.test')->sole()->tenant;
        $this->assertNotNull($tenant->currentStay);
        $this->assertSame(0, Payment::whereDate('paid_at', '>', today())->count());
        $this->assertSame(1, $tenant->bills()->withPaid()->get()->filter(fn (Bill $b) => $b->paymentStatus()->value === 'partial')->count());
    }
}
