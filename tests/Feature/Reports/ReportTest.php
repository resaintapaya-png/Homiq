<?php

namespace Tests\Feature\Reports;

use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use App\Queries\CollectionsReport;
use App\Queries\DashboardMetrics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00'));
        $this->staff = User::factory()->staff()->create();
    }

    private function bill(string $name, string $period, float $total): Bill
    {
        $tenant = Tenant::factory()->create(['full_name' => $name]);
        $stay = Stay::factory()->for($tenant)->create(['move_in_date' => '2026-06-01']);

        return Bill::factory()->for($stay)->for($tenant)->forPeriod(CarbonImmutable::parse($period))
            ->create(['rent_amount' => $total, 'total_amount' => $total]);
    }

    private function pay(Bill $bill, float $amount, string $date, PaymentMethod $method): void
    {
        Payment::factory()->for($bill)->create(['amount' => $amount, 'paid_at' => $date, 'method' => $method]);
    }

    public function test_collections_are_grouped_by_day_and_method_with_totals(): void
    {
        $bill = $this->bill('Ana Cruz', '2026-12-01', 20000);
        $this->pay($bill, 1000, '2026-12-02', PaymentMethod::Cash);
        $this->pay($bill, 500.50, '2026-12-02', PaymentMethod::GCash);
        $this->pay($bill, 2000, '2026-12-02', PaymentMethod::Cash);
        $this->pay($bill, 700, '2026-12-05', PaymentMethod::GCash);
        $this->pay($bill, 999, '2026-11-30', PaymentMethod::Cash); // outside the range

        $report = app(CollectionsReport::class)->between(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-10'));

        $this->assertSame([PaymentMethod::Cash, PaymentMethod::GCash], $report['methods']);
        $this->assertCount(2, $report['days']);
        $this->assertSame(['cash' => 300000, 'gcash' => 50050], $report['days'][0]['methods']);
        $this->assertSame(350050, $report['days'][0]['total']);
        $this->assertSame(3, $report['days'][0]['count']);
        $this->assertSame(['cash' => 300000, 'gcash' => 120050], $report['totals']);
        $this->assertSame(420050, $report['total']);
        $this->assertSame(4, $report['count']);
    }

    public function test_collections_page_defaults_to_this_month_and_prints(): void
    {
        $bill = $this->bill('Ana Cruz', '2026-12-01', 5000);
        $this->pay($bill, 1500, '2026-12-03', PaymentMethod::BankTransfer);
        $this->pay($bill, 800, '2026-11-20', PaymentMethod::Cash);

        $this->actingAs($this->staff)->get('/reports/collections')
            ->assertOk()
            ->assertSee('1 Dec 2026 to 10 Dec 2026')
            ->assertSee('Bank transfer')
            ->assertSee('₱1,500.00')
            ->assertDontSee('₱800.00')
            ->assertSee('window.print()', false);

        $this->actingAs($this->staff)->get('/reports/collections?from=2026-11-01&to=2026-11-30')
            ->assertSee('₱800.00')->assertDontSee('₱1,500.00');
    }

    public function test_collections_range_is_validated(): void
    {
        $this->actingAs($this->staff)->get('/reports/collections?from=2026-12-10&to=2026-12-01')
            ->assertSessionHasErrors(['to' => 'The end date must be on or after the start date.']);
        $this->actingAs($this->staff)->get('/reports/collections?from=2024-01-01&to=2026-12-01')
            ->assertSessionHasErrors(['to' => 'Choose a range of a year or less.']);
    }

    public function test_unpaid_balances_by_tenant(): void
    {
        $older = $this->bill('Ana Cruz', '2026-10-01', 3000);
        $this->pay($older, 1000, '2026-10-04', PaymentMethod::Cash);
        $newer = Bill::factory()->for($older->stay)->for($older->tenant)->forPeriod(CarbonImmutable::parse('2027-01-01'))
            ->create(['rent_amount' => 3500, 'total_amount' => 3500]);
        $paid = $this->bill('Ben Reyes', '2026-12-01', 4000);
        $this->pay($paid, 4000, '2026-12-03', PaymentMethod::Cash);
        $this->bill('Cara Lim', '2026-12-01', 4200);

        $this->actingAs($this->staff)->get('/reports/balances')
            ->assertOk()
            ->assertSee('₱9,700.00')   // total owed: 2,000 + 3,500 + 4,200
            ->assertSee('₱6,200.00')   // overdue: Ana's October 2,000 + Cara's 4,200
            ->assertSeeInOrder(['Ana Cruz', '₱2,000.00', '₱5,500.00', 'Cara Lim', '₱4,200.00'])
            ->assertDontSee('Ben Reyes');
    }

    public function test_statement_picker_lists_tenants_with_stays(): void
    {
        $this->bill('Ana Cruz', '2026-12-01', 3000);
        Tenant::factory()->create(['full_name' => 'Never Moved In']);

        $this->actingAs($this->staff)->get('/reports')
            ->assertOk()->assertSee('Ana Cruz')->assertDontSee('Never Moved In');
        $this->actingAs($this->staff)->get('/reports?search=zzz')->assertSee('No tenants match');
    }

    public function test_tenants_cannot_open_reports(): void
    {
        $tenant = User::factory()->tenant()->create();

        foreach (['/reports', '/reports/collections', '/reports/balances'] as $url) {
            $this->actingAs($tenant)->get($url)->assertForbidden();
        }
    }

    public function test_deposits_applied_are_not_counted_as_money_received(): void
    {
        $bill = $this->bill('Ana Cruz', '2026-12-01', 5000);
        $this->pay($bill, 2000, '2026-12-02', PaymentMethod::Cash);
        $this->pay($bill, 3000, '2026-12-04', PaymentMethod::DepositApplied);

        $report = app(CollectionsReport::class)->between(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-10'));
        $this->assertSame(200000, $report['total']);
        $this->assertSame(300000, $report['deposits_applied']);
        $this->assertSame([PaymentMethod::Cash], $report['methods']);

        $this->actingAs($this->staff)->get('/reports/collections')
            ->assertSee('₱2,000.00')
            ->assertSee('of deposits were applied to bills at move-out');

        $this->assertSame(200000, app(DashboardMetrics::class)->kpis()['collected_this_month']);
    }
}
