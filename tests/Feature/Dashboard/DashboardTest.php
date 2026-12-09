<?php

namespace Tests\Feature\Dashboard;

use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Models\User;
use App\Queries\DashboardMetrics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Room $roomA;

    private Room $roomB;

    private Stay $ana;

    private Stay $ben;

    private Stay $cara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00'));

        // Beds: A has 4, B has 2, C is closed with 3 (not counted). 6 open beds.
        $this->roomA = Room::factory()->create(['code' => '101', 'capacity' => 4]);
        $this->roomB = Room::factory()->create(['code' => '102', 'capacity' => 2]);
        Room::factory()->create(['code' => '103', 'capacity' => 3, 'status' => RoomStatus::Closed]);

        $this->ana = Stay::factory()->for($this->roomA)->create(['move_in_date' => '2026-06-01', 'monthly_rate' => 3500]);
        $this->ben = Stay::factory()->for($this->roomA)->create(['move_in_date' => '2026-11-20', 'monthly_rate' => 3500]);
        $this->cara = Stay::factory()->for($this->roomB)->create(['move_in_date' => '2026-09-01', 'monthly_rate' => 4000]);
        // Left in October: counted in occupancy for June–September only.
        Stay::factory()->for($this->roomB)->create(['move_in_date' => '2026-06-15', 'move_out_date' => '2026-10-31']);

        // November: Ana paid in full, Cara paid part. December: Ana partly, Ben nothing, Cara nothing.
        $novAna = $this->bill($this->ana, '2026-11-01', 3500);
        $novCara = $this->bill($this->cara, '2026-11-01', 4000);
        $decAna = $this->bill($this->ana, '2026-12-01', 3700);
        $this->bill($this->ben, '2026-12-01', 3500);
        $this->bill($this->cara, '2026-12-01', 4200);

        $this->pay($novAna, 3500, '2026-11-04', PaymentMethod::Cash);
        $this->pay($novCara, 1000, '2026-11-07', PaymentMethod::GCash);
        $this->pay($decAna, 1700, '2026-12-03', PaymentMethod::GCash);

        MaintenanceRequest::factory()->for($this->roomA)->create();
        MaintenanceRequest::factory()->for($this->roomA)->inProgress()->create();
        MaintenanceRequest::factory()->for($this->roomA)->resolved()->create();
    }

    private function bill(Stay $stay, string $period, float $total): Bill
    {
        return Bill::factory()->for($stay)->for($stay->tenant)->forPeriod(CarbonImmutable::parse($period))
            ->create(['rent_amount' => $total, 'total_amount' => $total]);
    }

    private function pay(Bill $bill, float $amount, string $date, PaymentMethod $method): void
    {
        Payment::factory()->for($bill)->create(['amount' => $amount, 'paid_at' => $date, 'method' => $method]);
    }

    public function test_kpis_come_from_the_data(): void
    {
        $kpis = app(DashboardMetrics::class)->kpis();

        $this->assertSame(50.0, $kpis['occupancy_rate']);        // 3 of 6 open beds
        $this->assertSame(3, $kpis['occupied_beds']);
        $this->assertSame(6, $kpis['open_beds']);
        $this->assertSame(3, $kpis['vacant_beds']);
        $this->assertSame(3, $kpis['current_tenants']);
        $this->assertSame(1140000, $kpis['billed_this_month']);  // 3,700 + 3,500 + 4,200
        $this->assertSame(170000, $kpis['collected_this_month']); // 1,700 paid on 3 Dec
        $this->assertSame(1270000, $kpis['outstanding']);        // 3,000 (Nov Cara) + 2,000 + 3,500 + 4,200
        $this->assertSame(4, $kpis['overdue_bills']);            // all four were due by 5 Dec
        $this->assertSame(2, $kpis['open_requests']);
    }

    public function test_collections_and_billed_vs_collected_by_month(): void
    {
        $metrics = app(DashboardMetrics::class);

        $collections = collect($metrics->collectionsByMonth(12));
        $this->assertCount(12, $collections);
        $this->assertSame('2026-01', $collections->first()['month']);
        $this->assertSame('2026-12', $collections->last()['month']);
        $this->assertSame(450000, $collections->firstWhere('month', '2026-11')['collected']);
        $this->assertSame(170000, $collections->firstWhere('month', '2026-12')['collected']);
        $this->assertSame(0, $collections->firstWhere('month', '2026-10')['collected']);

        $pairs = collect($metrics->billedVsCollected(6));
        $this->assertCount(6, $pairs);
        $this->assertSame(['month' => '2026-11', 'label' => 'Nov 2026', 'billed' => 750000, 'collected' => 450000], $pairs->firstWhere('month', '2026-11'));
        $this->assertSame(1140000, $pairs->firstWhere('month', '2026-12')['billed']);
    }

    public function test_occupancy_by_month_is_derived_from_stays(): void
    {
        $rates = collect(app(DashboardMetrics::class)->occupancyByMonth(12))->keyBy('month');

        $this->assertSame(0, $rates['2026-05']['occupied']);
        $this->assertSame(2, $rates['2026-06']['occupied']);  // Ana + the October leaver
        $this->assertSame(3, $rates['2026-09']['occupied']);  // + Cara
        $this->assertSame(2, $rates['2026-10']['occupied']);  // the leaver moved out on 31 Oct
        $this->assertSame(3, $rates['2026-11']['occupied']);  // + Ben
        $this->assertSame(50.0, $rates['2026-12']['rate']);
    }

    public function test_outstanding_by_age(): void
    {
        $buckets = collect(app(DashboardMetrics::class)->outstandingByAge())->keyBy('key');

        $this->assertSame(0, $buckets['current']['amount']);
        $this->assertSame(['key' => '1_30', 'label' => '1–30 days overdue', 'amount' => 970000, 'bills' => 3], $buckets['1_30']);   // December, 5 days late
        $this->assertSame(['key' => '31_60', 'label' => '31–60 days overdue', 'amount' => 300000, 'bills' => 1], $buckets['31_60']); // Cara's November, 35 days late
        $this->assertSame(0, $buckets['60_plus']['amount']);
    }

    public function test_dashboard_page_shows_the_numbers_board_and_lists(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('3 of 6 beds taken in open rooms.')
            ->assertSee('50%')
            ->assertSee('₱11,400.00')
            ->assertSee('₱1,700.00')
            ->assertSee('₱12,700.00')
            ->assertSee('Room board')
            ->assertSee('101')->assertSee('Has vacancy')->assertSee('Closed')
            ->assertSee($this->ben->tenant->full_name)  // moved in 20 Nov
            ->assertSee('Moved in')
            ->assertSee('data-chart="collections"', false)
            ->assertSee('Show as table');
    }
}
