<?php

namespace Database\Seeders;

use App\Enums\DepositStatus;
use App\Enums\MaintenanceStatus;
use App\Models\Bill;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use App\Services\MaintenanceService;
use App\Services\PaymentService;
use App\Services\RoomService;
use App\Services\StayService;
use App\Services\TenantService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * A realistic, internally consistent boarding house: six months of history replayed in date order
 * through the real services (move-ins, monthly billing, utilities, payments, move-outs, a transfer,
 * a rate change, maintenance), so every record follows the same rules as the app.
 *
 * All dates are relative to today. Local and testing only. Runs once: if rooms exist, it does nothing.
 */
class DemoResidenceSeeder extends Seeder
{
    /** Pesos per kWh used for the electricity readings. */
    private const KWH_RATE = 12.85;

    private CarbonImmutable $today;

    private CarbonImmutable $realNow;

    /** First month with bills: five months before this one. */
    private CarbonImmutable $start;

    private User $staff;

    private User $admin;

    /** @var array<string, Room> */
    private array $rooms = [];

    /** @var array<string, Tenant> keyed by short handle */
    private array $tenants = [];

    /** @var array<string, array<string, mixed>> */
    private array $profiles = [];

    public function __construct(
        private readonly StayService $stays,
        private readonly BillingService $billing,
        private readonly PaymentService $payments,
        private readonly MaintenanceService $maintenance,
        private readonly TenantService $tenantService,
        private readonly RoomService $roomService,
    ) {}

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo seeders only run in local or testing environments.');
        }

        if (Room::query()->exists()) {
            $this->command?->info('Rooms already exist, so the demo residence was not seeded again.');

            return;
        }

        $original = Carbon::getTestNow();
        mt_srand(2026);

        try {
            $this->realNow = CarbonImmutable::now();
            $this->today = $this->realNow->startOfDay();
            $this->start = $this->today->startOfMonth()->subMonths(5);
            $this->staff = User::where('email', 'staff@homiq.test')->firstOrFail();
            $this->admin = User::where('email', 'admin@homiq.test')->firstOrFail();

            $this->createRooms();
            $this->createTenants();
            $this->replayHistory();
            $this->replayMaintenance();
        } finally {
            Carbon::setTestNow($original);
            mt_srand();
        }
    }

    // ---------------------------------------------------------------- setup

    private function createRooms(): void
    {
        $this->at($this->start->subMonths(14));

        $rooms = [
            ['101', 'Garden Room', 1, 1, 5500, 'Private bath, garden view, aircon'],
            ['102', null, 1, 2, 4300, 'Aircon, two study desks'],
            ['103', null, 1, 4, 3300, 'Two bunk beds, ceiling fans, lockers'],
            ['104', null, 1, 2, 4300, 'Aircon, two study desks'],
            ['201', 'Corner Room', 2, 1, 5500, 'Private bath, aircon, corner windows'],
            ['202', null, 2, 4, 3300, 'Two bunk beds, ceiling fans, lockers'],
            ['203', null, 2, 2, 4200, 'Aircon, shared bath on the floor'],
            ['204', null, 2, 2, 4200, 'Aircon, shared bath on the floor'],
            ['301', 'Loft', 3, 4, 3500, 'High ceiling, two bunk beds, roof deck access'],
            ['302', null, 3, 2, 4200, 'Aircon, small balcony'],
            ['303', null, 3, 1, 5200, 'Aircon, study nook'],
            ['304', null, 3, 1, 5200, 'Aircon, study nook'],
        ];

        foreach ($rooms as [$code, $name, $floor, $capacity, $rate, $amenities]) {
            $this->rooms[$code] = $this->roomService->create([
                'code' => $code,
                'name' => $name,
                'floor' => $floor,
                'capacity' => $capacity,
                'monthly_rate' => $rate,
                'amenities' => $amenities,
            ]);
        }
    }

    private function createTenants(): void
    {
        // handle => [full name, phone, school or work, home, emergency contact, payment habit, preferred method, base kWh]
        $people = [
            'andrea' => ['Andrea Villanueva', '0917 482 1937', 'Nursing student, University of Santo Tomas', 'Brgy. Tabuc Suba, Jaro, Iloilo City', 'Rosario Villanueva (mother)', 'andrea', 'gcash', 62],
            'patricia' => ['Patricia Gomez', '0918 233 4071', 'Pharmacist, Mercury Drug España', 'Poblacion, Lipa City, Batangas', 'Eduardo Gomez (father)', 'reliable', 'bank_transfer', 88],
            'mark' => ['Mark Anthony Reyes', '0927 615 9902', 'IT student, Mapúa University', 'Brgy. San Isidro, Cabanatuan City', 'Lorna Reyes (mother)', 'late', 'cash', 55],
            'joshua' => ['Joshua Bautista', '0916 770 2384', 'Engineering student, Mapúa University', 'Calle Real, Dumaguete City', 'Gilbert Bautista (father)', 'reliable', 'gcash', 52],
            'carlo' => ['Carlo Mendoza', '0935 118 4426', 'Customer support, Concentrix Sampaloc', 'Brgy. Banilad, Cebu City', 'Teresa Mendoza (mother)', 'reliable', 'gcash', 41],
            'ramon' => ['Ramon Aquino', '0947 302 6185', 'Accountancy student, Far Eastern University', 'Rizal Ave., Dagupan City', 'Celia Aquino (mother)', 'reliable', 'cash', 38],
            'kevin' => ['Kevin Navarro', '0998 451 0739', 'Criminology student, University of the East', 'Brgy. Marasbaras, Tacloban City', 'Nestor Navarro (father)', 'behind', 'cash', 44],
            'bea' => ['Bea Santiago', '0919 664 2810', 'Medical technologist, UST Hospital', 'Magsaysay Ave., Naga City', 'Ramon Santiago (father)', 'reliable', 'bank_transfer', 60],
            'kristine' => ['Kristine Lim', '0927 840 3356', 'Architecture student, University of Santo Tomas', 'Brgy. Poblacion, Tagbilaran City', 'Grace Lim (mother)', 'partial', 'gcash', 58],
            'sofia' => ['Sofia Ramos', '0917 395 6620', 'Junior auditor, SGV & Co.', 'Brgy. Dolores, San Fernando, Pampanga', 'Carmen Ramos (mother)', 'reliable', 'bank_transfer', 92],
            'nicole' => ['Nicole Fernandez', '0956 207 1148', 'Nursing student, Far Eastern University', 'Brgy. Mandalagan, Bacolod City', 'Arlene Fernandez (mother)', 'reliable', 'gcash', 36],
            'hazel' => ['Hazel Domingo', '0915 862 4093', 'Education student, Philippine Normal University', 'Brgy. Centro, Tuguegarao City', 'Felipe Domingo (father)', 'reliable', 'cash', 34],
            'joanna' => ['Joanna Pascual', '0945 731 2207', 'Call center agent, Teleperformance', 'Brgy. Cogon, Ormoc City', 'Ligaya Pascual (mother)', 'late', 'gcash', 40],
            'camille' => ['Camille Torres', '0917 218 5574', 'Psychology student, University of Santo Tomas', 'Brgy. Lapasan, Cagayan de Oro', 'Victor Torres (father)', 'reliable', 'gcash', 57],
            'rhea' => ['Rhea Manalo', '0928 410 7736', 'Dental student, Centro Escolar University', 'Brgy. Kumintang, Batangas City', 'Josefina Manalo (mother)', 'reliable', 'cash', 54],
            'lovely' => ['Lovely Garcia', '0936 594 8821', 'Tourism student, Lyceum of the Philippines', 'Brgy. Bagumbayan, Legazpi City', 'Remedios Garcia (mother)', 'reliable', 'gcash', 50],
            'daniel' => ['Daniel Cruz', '0917 063 2489', 'Nursing student, Our Lady of Fatima University', 'Brgy. Poblacion, Malolos, Bulacan', 'Romeo Cruz (father)', 'reliable', 'gcash', 39],
            'jp' => ['John Paul Santos', '0926 377 1650', 'Fine arts student, University of Santo Tomas', 'Brgy. San Roque, Antipolo City', 'Marites Santos (mother)', 'reliable', 'cash', 37],
            'miguel' => ['Miguel Ocampo', '0995 248 3019', 'Marketing student, San Beda University', 'Brgy. Sto. Niño, Angeles City', 'Danilo Ocampo (father)', 'partial', 'cash', 42],
            'angelo' => ['Angelo Dizon', '0918 726 0485', 'Graphic designer, freelance', 'Brgy. Bayanan, Calapan City', 'Wilma Dizon (mother)', 'reliable', 'bank_transfer', 70],
            'gabriel' => ['Gabriel Tan', '0917 905 3362', 'Law student, San Beda University', 'Brgy. Kauswagan, Cagayan de Oro', 'Henry Tan (father)', 'late', 'bank_transfer', 86],
            'jerome' => ['Jerome Castillo', '0947 118 6290', 'Electrical engineering student, Mapúa University', 'Brgy. Poblacion, Santa Cruz, Laguna', 'Cynthia Castillo (mother)', 'reliable', 'gcash', 40],
            'renz' => ['Renz Salazar', '0966 302 7714', 'Data encoder, Robinsons Land', 'Brgy. Carmen, Cagayan de Oro', 'Elena Salazar (mother)', 'reliable', 'gcash', 55],
            // Former tenants
            'paolo' => ['Paolo Ramirez', '0919 554 0273', 'Graduated, Far Eastern University', 'Brgy. Bulua, Cagayan de Oro', 'Alma Ramirez (mother)', 'reliable', 'cash', 39],
            'mae' => ['Mae Villareal', '0927 663 1840', 'Review center student (Nursing board exam)', 'Brgy. Taculing, Bacolod City', 'Susan Villareal (mother)', 'leaving', 'gcash', 35],
            'bianca' => ['Bianca Flores', '0917 448 2096', 'Intern, Manila Doctors Hospital', 'Brgy. San Jose, Roxas City', 'Mario Flores (father)', 'reliable', 'gcash', 56],
            'christian' => ['Christian Lopez', '0935 280 9915', 'Graduated, University of the East', 'Brgy. Lourdes, Puerto Princesa', 'Annabelle Lopez (mother)', 'reliable', 'cash', 38],
            'arvin' => ['Arvin Pineda', '0928 771 3062', 'Seafarer trainee, PMI Colleges', 'Brgy. Baybay, Roxas City', 'Benjie Pineda (father)', 'reliable', 'bank_transfer', 60],
            'faith' => ['Faith Morales', '0916 304 5587', 'Teacher, moved to a school in Bulacan', 'Brgy. Libertad, Butuan City', 'Ruben Morales (father)', 'reliable', 'gcash', 84],
            // Applicants who haven't moved in
            'trisha' => ['Trisha Valdez', '0917 820 6643', 'Incoming nursing student, Far Eastern University', 'Brgy. Poblacion, Kalibo, Aklan', 'Jocelyn Valdez (mother)', 'reliable', 'gcash', 40],
            'noel' => ['Noel Garcia', '0927 155 9038', 'Software developer, Accenture', 'Brgy. Tetuan, Zamboanga City', 'Rolando Garcia (father)', 'reliable', 'bank_transfer', 80],
        ];

        $notes = [
            'trisha' => 'Reserved the free bed in room 202 from next month. Deposit to be paid on move-in.',
            'noel' => 'Asked for a single room. Call him when 304 reopens.',
            'kevin' => 'Agreed to settle the two unpaid months by the 20th.',
        ];

        foreach ($people as $handle => [$name, $phone, $work, $home, $contact, $habit, $method, $kwh]) {
            $email = strtolower(str_replace([' ', 'ñ'], ['.', 'n'], $name)).'@example.com';
            $this->tenants[$handle] = $this->tenantService->create([
                'full_name' => $name,
                'phone' => $phone,
                'email' => $email,
                'home_address' => $home,
                'emergency_contact_name' => $contact,
                'emergency_contact_phone' => '09'.mt_rand(15, 99).' '.mt_rand(100, 999).' '.mt_rand(1000, 9999),
                'school_or_work' => $work,
                'notes' => $notes[$handle] ?? null,
            ]);
            $this->profiles[$handle] = ['habit' => $habit, 'method' => $method, 'kwh' => $kwh];
        }

        $this->tenants['andrea']->update(['user_id' => User::where('email', 'tenant@homiq.test')->value('id')]);
    }

    // ---------------------------------------------------------------- history

    private function replayHistory(): void
    {
        // Lived here before the first billed month (the house started using the system then).
        $before = [
            ['andrea', '203', 92], ['patricia', '101', 310], ['mark', '102', 240], ['joshua', '102', 150],
            ['carlo', '103', 200], ['ramon', '103', 125], ['kevin', '103', 70], ['paolo', '103', 400],
            ['bea', '104', 180], ['bianca', '104', 60], ['sofia', '201', 270], ['nicole', '202', 160],
            ['hazel', '202', 140], ['joanna', '202', 95], ['lovely', '202', 210], ['rhea', '204', 130],
            ['daniel', '301', 230], ['jp', '301', 175], ['miguel', '301', 110], ['christian', '301', 380],
            ['angelo', '302', 205], ['arvin', '302', 85], ['faith', '303', 330],
        ];

        foreach ($before as [$handle, $room, $daysBefore]) {
            $this->moveIn($handle, $room, $this->start->subDays($daysBefore));
        }

        $events = [
            ['out', 'faith', $this->start->endOfMonth()->startOfDay()],
            ['in', 'gabriel', $this->day(1, 1), '303'],
            ['in', 'camille', $this->day(1, 1), '203'],
            ['out', 'arvin', $this->day(1, 15)],
            ['out', 'bianca', $this->day(1, 31)],
            ['in', 'kristine', $this->day(2, 15), '104'],
            ['out', 'paolo', $this->day(2, 28)],
            ['transfer', 'lovely', $this->day(2, 31), '204'],
            ['rate', '101', $this->day(3, 1), 5800],
            ['in', 'mae', $this->day(3, 10), '202'],
            ['out', 'christian', $this->day(3, 31)],
            ['out', 'mae', $this->today->subDays(12)],
            ['in', 'renz', $this->today->subDays(20), '302'],
            ['in', 'jerome', $this->today->subDays(9), '103'],
        ];
        usort($events, fn ($a, $b) => $a[2] <=> $b[2]);

        for ($m = 0; $m <= 5; $m++) {
            $period = $this->start->addMonths($m);
            $this->at($period->setTime(8, 0));
            $this->billing->generateForMonth($period, $this->staff);
            $this->at($period->addDay()->setTime(9, 30));
            $this->enterUtilities($period);

            $thisMonth = array_filter($events, fn ($e) => $e[2]->isSameMonth($period) && $e[2]->lte($this->today));
            $arrivals = array_filter($thisMonth, fn ($e) => in_array($e[0], ['in', 'rate'], true));
            $departures = array_filter($thisMonth, fn ($e) => in_array($e[0], ['out', 'transfer'], true));

            // Arrivals first (they get a bill), then the month's payments, then departures,
            // so whoever leaves has paid as usual and settles only what's left.
            foreach ($arrivals as $event) {
                $this->handle($event, $period);
            }

            foreach (Bill::query()->forPeriod($period)->with('tenant')->get() as $bill) {
                $this->payBill($bill, $m);
            }

            foreach ($departures as $event) {
                $this->handle($event, $period);
            }
        }

        // The empty single is closed for repainting after a leak from the roof deck.
        $this->at($this->today->subDays(16)->setTime(10, 0));
        $this->roomService->close($this->rooms['304']->fresh());
        $this->rooms['304']->update(['notes' => 'Closed for repainting after a leak from the roof deck. Reopen once the walls are dry.']);
    }

    /** @param array<int, mixed> $event */
    private function handle(array $event, CarbonImmutable $period): void
    {
        [$type, $subject, $date] = $event;

        match ($type) {
            'in' => $this->moveInDuringMonth($subject, $event[3], $date, $period),
            'out' => $this->moveOut($subject, $date),
            'transfer' => $this->transfer($subject, $event[3], $date),
            'rate' => $this->changeRate($subject, $event[3], $date),
        };
    }

    private function moveIn(string $handle, string $room, CarbonImmutable $date): Stay
    {
        $this->at($date->setTime(10, 0));

        $stay = $this->stays->moveIn($this->tenants[$handle], $this->rooms[$room]->fresh(), [
            'move_in_date' => $date->toDateString(),
            'deposit_amount' => $this->rooms[$room]->fresh()->monthly_rate,
        ]);

        if (in_array($handle, ['mae', 'camille'], true)) {
            $this->tenantService->createLogin($this->tenants[$handle], $this->tenants[$handle]->email);
        }

        return $stay;
    }

    /** A mid-month arrival: staff run the month's generation again, which bills only the newcomer (prorated). */
    private function moveInDuringMonth(string $handle, string $room, CarbonImmutable $date, CarbonImmutable $period): void
    {
        $stay = $this->moveIn($handle, $room, $date);
        $this->billing->generateForMonth($period, $this->staff);

        $bill = $stay->bills()->forPeriod($period)->first();
        if ($bill) {
            $share = ($period->daysInMonth - $date->day + 1) / $period->daysInMonth;
            $this->enterUtilitiesFor($bill, $share);
        }
    }

    private function moveOut(string $handle, CarbonImmutable $date): void
    {
        $tenant = $this->tenants[$handle]->fresh();
        $stay = $tenant->currentStay()->firstOrFail();
        $this->at($date->setTime(15, 0));

        if ($handle === 'mae') {
            // Pays part in cash and asks to apply ₱2,500 of her ₱3,300 deposit to the rest.
            $owed = $tenant->outstandingCents();
            $toPay = max(0, $owed - 250000);
            $this->settle($tenant, $toPay, $date);
            $this->stays->moveOut($stay, [
                'move_out_date' => $date->toDateString(),
                'deposit_status' => DepositStatus::Applied,
                'notes' => 'Passed the nursing board exam and moved home to Bacolod.',
            ], $this->staff);

            return;
        }

        $this->settle($tenant, $tenant->outstandingCents(), $date);
        $this->stays->moveOut($stay, [
            'move_out_date' => $date->toDateString(),
            'deposit_status' => DepositStatus::Refunded,
            'notes' => 'Room checked: no damage. Keys returned.',
        ], $this->staff);
    }

    private function transfer(string $handle, string $room, CarbonImmutable $date): void
    {
        $this->at($date->setTime(16, 0));
        $stay = $this->tenants[$handle]->currentStay()->firstOrFail();
        $this->stays->transfer($stay, $this->rooms[$room]->fresh(), [
            'transfer_date' => $date->toDateString(),
            'notes' => 'Asked for a quieter double room.',
        ]);
    }

    private function changeRate(string $room, int $rate, CarbonImmutable $date): void
    {
        $this->at($date->setTime(11, 0));
        $this->rooms[$room] = $this->roomService->changeRate($this->rooms[$room]->fresh(), (string) $rate);
    }

    // ---------------------------------------------------------------- bills and payments

    private function enterUtilities(CarbonImmutable $period): void
    {
        foreach (Bill::query()->forPeriod($period)->whereDoesntHave('payments')->with('tenant')->get() as $bill) {
            if (Money::cents($bill->electricity_amount) === 0) {
                $this->enterUtilitiesFor($bill, 1.0);
            }
        }
    }

    /** Electricity from a sub-meter reading (hotter months use more), water as an equal share. */
    private function enterUtilitiesFor(Bill $bill, float $share): void
    {
        $handle = $this->handleFor($bill->tenant_id);
        $season = match ($bill->period->month) {
            3, 4, 5 => 1.35,
            6, 7, 8 => 1.12,
            12, 1, 2 => 0.9,
            default => 1.0,
        };
        $kwh = max(8, (int) round(($this->profiles[$handle]['kwh'] * $season + mt_rand(-6, 6)) * $share));
        $electricity = round($kwh * self::KWH_RATE, 2);
        $water = round(200 * $share, 2);
        $laundry = in_array($handle, ['sofia', 'patricia', 'gabriel'], true) && $share === 1.0;
        $notes = trim(($bill->notes ? $bill->notes."\n" : '').sprintf('Electricity: %d kWh at ₱%s/kWh. Water: equal share of the building meter.', $kwh, number_format(self::KWH_RATE, 2)));

        $this->billing->updateCharges($bill, [
            'electricity_amount' => number_format($electricity, 2, '.', ''),
            'water_amount' => number_format($water, 2, '.', ''),
            'other_amount' => $laundry ? '450.00' : '0',
            'other_description' => $laundry ? 'Laundry service (3 loads)' : null,
            'notes' => $notes,
        ]);
    }

    /** Pays a month's bill the way this tenant usually pays. */
    private function payBill(Bill $bill, int $month): void
    {
        $handle = $this->handleFor($bill->tenant_id);
        $habit = $this->profiles[$handle]['habit'];
        $total = Money::cents($bill->fresh()->total_amount);
        $due = $bill->due_date;
        $created = CarbonImmutable::parse($bill->created_at)->startOfDay();
        $last = $month === 5;
        $lastPastMonth = $month === 4;

        $plan = match ($habit) {
            'late' => [[$due->addDays(mt_rand(6, 16)), $total]],
            'partial' => $lastPastMonth || $last
                ? [[$due->addDays(mt_rand(0, 3)), (int) round($total * 0.6, -2)]]
                : [[$due->addDays(mt_rand(-1, 2)), (int) round($total * 0.6, -2)], [$due->addDays(mt_rand(12, 18)), $total]],
            'behind' => $month >= 4 ? [] : [[$due->addDays(mt_rand(-2, 3)), $total]],
            // Leaving after the board exam: holds back the last bill and settles it at move-out.
            'leaving' => $month >= 4 ? [] : [[$due->addDays(mt_rand(-3, 1)), $total]],
            'andrea' => match (true) {
                $last => [],
                $lastPastMonth => [[$due->addDays(1), 200000]],
                default => [[$due->addDays(mt_rand(-3, 0)), $total]],
            },
            default => [[$due->addDays(mt_rand(-4, 1)), $total]],
        };

        $paidSoFar = 0;
        foreach ($plan as [$date, $amount]) {
            $date = $date->max($created);
            if ($date->gt($this->today)) {
                continue;
            }

            $balance = $bill->fresh()->balanceCents();
            $pay = min($amount - $paidSoFar, $balance);
            if ($pay <= 0) {
                continue;
            }

            $this->record($bill, $pay, $date, $handle);
            $paidSoFar += $pay;
        }
    }

    /** Pays a tenant's open bills, oldest first, up to the given amount. */
    private function settle(Tenant $tenant, int $cents, CarbonImmutable $date): void
    {
        foreach ($tenant->outstandingBills() as $bill) {
            if ($cents <= 0) {
                break;
            }
            $pay = min($cents, $bill->balanceCents());
            $this->record($bill, $pay, $date, $this->handleFor($tenant->id), 'cash');
            $cents -= $pay;
        }
    }

    private function record(Bill $bill, int $cents, CarbonImmutable $date, string $handle, ?string $method = null): void
    {
        $method ??= $this->profiles[$handle]['method'];
        $this->at($date->setTime(mt_rand(9, 18), mt_rand(0, 59)));

        $this->payments->record($bill, [
            'amount' => number_format($cents / 100, 2, '.', ''),
            'method' => $method,
            'paid_at' => $date->toDateString(),
            'reference' => match ($method) {
                'gcash' => (string) mt_rand(1000, 9999).mt_rand(100, 999).mt_rand(100000, 999999),
                'bank_transfer' => 'BPI-'.mt_rand(10000000, 99999999),
                default => null,
            },
        ], mt_rand(1, 5) === 1 ? $this->admin : $this->staff);
    }

    // ---------------------------------------------------------------- maintenance

    private function replayMaintenance(): void
    {
        // [reported, room, tenant handle or null (staff), title, details, priority, started, resolved, resolution]
        $requests = [
            [$this->day(0, 12), '102', 'joshua', 'Shower drain is slow', 'Water pools for a few minutes after each shower.', 'normal', $this->day(0, 13), $this->day(0, 14), 'Cleared the drain and replaced the strainer.'],
            [$this->day(1, 6), '101', 'patricia', 'Aircon isn’t cooling', 'It runs but only blows warm air, even on the lowest setting.', 'urgent', null, $this->day(1, 7), 'Cleaned the filters and coils and topped up the refrigerant. Cooling normally again.'],
            [$this->day(1, 20), '301', null, 'Roof leaks near the window when it rains', 'Found on inspection after the storm: water marks on the wall below the window.', 'urgent', $this->day(1, 20), $this->day(1, 23), 'Resealed the flashing around the window and replaced two roof sheets.'],
            [$this->day(2, 9), '203', 'andrea', 'Curtain rod fell off the wall', 'The left bracket pulled out of the wall.', 'low', null, $this->day(2, 11), 'Re-anchored both brackets with wall plugs.'],
            [$this->day(2, 18), '202', 'hazel', 'Door hinge is loose', 'The door scrapes the floor and is hard to lock.', 'normal', $this->day(2, 19), $this->day(2, 19), 'Tightened the hinges and replaced one stripped screw.'],
            [$this->day(3, 5), '204', null, 'Hallway light outside 204 is out', null, 'low', null, $this->day(3, 5), 'Replaced the bulb.'],
            [$this->day(4, 8), '103', 'carlo', 'Wi-Fi drops every evening', 'Disconnects around 8 PM almost every night.', 'normal', $this->day(4, 9), $this->day(4, 10), 'Moved the room’s access point away from the microwave wall and updated its firmware.'],
            [$this->today->subDays(6), '201', 'sofia', 'Water heater trips the breaker', 'The breaker trips a few seconds after the heater turns on, so there’s no hot water.', 'urgent', $this->today->subDays(5), null, null],
            [$this->today->subDays(4), '302', 'angelo', 'Cabinet door fell off its hinge', null, 'low', $this->today->subDays(2), null, null],
            [$this->today->subDays(3), '203', 'andrea', 'Bathroom faucet keeps dripping', "It drips all night, even when fully closed.\nStarted last week.", 'normal', null, null, null],
            [$this->today->subDays(2), '104', 'kristine', 'Window screen is torn', 'Mosquitoes get in at night.', 'low', null, null, null],
            [$this->today->subDays(1), '202', 'nicole', 'Very low water pressure in the shower', 'Only a trickle comes out since this morning.', 'urgent', null, null, null],
            [$this->today->subDays(1), '301', null, 'Ceiling fan wobbles at high speed', 'Noticed during the weekly walk-through.', 'normal', null, null, null],
        ];

        foreach ($requests as [$reported, $room, $handle, $title, $details, $priority, $started, $resolved, $resolution]) {
            if ($reported->gt($this->today)) {
                continue;
            }

            $this->at($reported->setTime(mt_rand(7, 21), mt_rand(0, 59)));
            $data = ['title' => $title, 'description' => $details, 'priority' => $priority];
            $request = $handle
                ? $this->maintenance->reportByTenant($this->tenants[$handle]->fresh(), $data, $this->tenants[$handle]->user ?? $this->staff)
                : $this->maintenance->reportByStaff([...$data, 'room_id' => $this->rooms[$room]->id], $this->staff);

            if ($started && $started->lte($this->today)) {
                $this->at($started->setTime(13, mt_rand(0, 59)));
                $this->maintenance->changeStatus($request, MaintenanceStatus::InProgress, null, $this->staff);
            }

            if ($resolved && $resolved->lte($this->today)) {
                $this->at($resolved->setTime(17, mt_rand(0, 59)));
                $this->maintenance->changeStatus($request->fresh(), MaintenanceStatus::Resolved, $resolution, $this->staff);
            }
        }
    }

    // ---------------------------------------------------------------- helpers

    /** Day $day of the $month-th billed month (0 = first), capped at the month's last day. */
    private function day(int $month, int $day): CarbonImmutable
    {
        $first = $this->start->addMonths($month);

        return $first->setDay(min($day, $first->daysInMonth));
    }

    /** Sets "now" for the services and timestamps, never past the real current time. */
    private function at(CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment->min($this->realNow));
    }

    private function handleFor(int $tenantId): string
    {
        foreach ($this->tenants as $handle => $tenant) {
            if ($tenant->id === $tenantId) {
                return $handle;
            }
        }

        throw new RuntimeException("Unknown demo tenant {$tenantId}.");
    }
}
