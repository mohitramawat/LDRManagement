<?php

namespace Tests\Feature;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\OwnerVoucherPeriod;
use App\Enums\OwnerVoucherStatus;
use App\Enums\SupplyItemCode;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\City;
use App\Models\OfficeExpenseCategory;
use App\Models\OtherOffice;
use App\Models\Route as TravelRoute;
use App\Models\TravelAgent;
use App\Models\User;
use App\Services\BookingPaymentService;
use App\Services\BookingService;
use App\Services\DailyBusSupplyService;
use App\Services\DashboardAnalyticsService;
use App\Services\OfficeExpenseService;
use App\Services\OtherOfficeLedgerService;
use App\Services\OwnerLedgerService;
use App\Services\OwnerVoucherService;
use Database\Seeders\CitySeeder;
use Database\Seeders\OfficeExpenseCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SupplyItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Task08ReportsPdfAndEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            SupplyItemSeeder::class,
            OfficeExpenseCategorySeeder::class,
            CitySeeder::class,
        ]);

        $this->admin = User::factory()->create(['name' => 'Mohit Ramawat']);
        $this->admin->assignRole('Admin');
    }

    public function test_unauthorized_users_cannot_access_reports_or_pdf_exports(): void
    {
        $owner = BusOwner::create(['name' => 'Auth Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-AU-0001', 'is_active' => true]);
        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Last7Days->value,
        ], $this->admin);

        $this->assertStringStartsWith('VCH-0001-', $voucher->voucher_number);
        $office = OtherOffice::create(['office_name' => 'Auth Counter', 'is_active' => true]);

        $staff = User::factory()->create();
        $staff->assignRole('Booking Staff');

        $this->actingAs($staff)->get('/admin/reports')->assertForbidden();
        $this->actingAs($staff)->get('/admin/reports/monthly-office/pdf')->assertForbidden();
        $this->actingAs($staff)->get("/admin/owner-vouchers/{$voucher->id}/pdf")->assertForbidden();
        $this->actingAs($staff)->get("/admin/reports/other-office-individual/pdf?other_office_id={$office->id}&oo_period=daily")->assertForbidden();
    }

    public function test_all_report_tabs_and_both_binary_pdf_exports_work_end_to_end(): void
    {
        $owner = BusOwner::create(['name' => 'Ramawat Fleet', 'phone' => '9829000101', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-PA-9001', 'is_active' => true]);
        $agent = TravelAgent::create(['name' => 'Phalodi Agency', 'is_active' => true]);
        $officeA = OtherOffice::create(['office_name' => 'Jain Travels Jaipur', 'is_active' => true, 'is_settled' => false]);
        $officeB = OtherOffice::create(['office_name' => 'Udaipur Partner Counter', 'is_active' => true, 'is_settled' => false]);

        $phalodi = City::where('name', 'PHALODI')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();
        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();

        TravelRoute::create([
            'route_name' => 'PHALODI - JAIPUR',
            'origin_city' => 'PHALODI',
            'destination_city' => 'JAIPUR',
            'is_active' => true,
        ]);

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // A. Direct Office Booking (2000 -> LDR 200, Owner 1800) + Partial Office Cash + Driver Receipt + Reversal
        $direct = app(BookingService::class)->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $bus->id,
            'from_city_id' => $phalodi->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => $today,
            'customer_name' => 'Ramesh Bishnoi',
            'customer_mobile' => '9829012345',
            'number_of_seats' => 2,
            'seat_numbers' => ['L1', 'L2'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        $p1 = app(BookingPaymentService::class)->recordPayment($direct->id, [
            'payment_date' => $today,
            'amount' => '1200.00',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
        ], $this->admin)['payment'];

        // B. Reverse & Replace p1 (1200 -> 1000)
        app(BookingPaymentService::class)->reverseAndReplace($p1->id, [
            'new_amount' => '1000.00',
            'correction_reason' => 'Corrected cash receipt count',
        ], $this->admin);

        // Second installment via Direct Owner/Driver (500) -> Customer Due stays 500, Office Collection stays 1000
        app(BookingPaymentService::class)->recordPayment($direct->id, [
            'payment_date' => $today,
            'amount' => '500.00',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'collection_channel' => BookingCollectionChannel::DirectOwnerDriver->value,
        ], $this->admin);

        // Agent Booking (1000 -> LDR 50, Agent 100, Owner 850) on yesterday
        $agentBooking = app(BookingService::class)->create([
            'booking_type' => BookingType::Agent->value,
            'bus_id' => $bus->id,
            'travel_agent_id' => $agent->id,
            'from_city_id' => $phalodi->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => $yesterday,
            'customer_name' => 'Meera Devi',
            'customer_mobile' => '9829054321',
            'number_of_seats' => 1,
            'seat_numbers' => ['L3'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        // Customer excess credit on agentBooking: overpay 1200 against 1000 with Admin confirmation
        app(BookingPaymentService::class)->recordPayment($agentBooking->id, [
            'payment_date' => $today,
            'amount' => '1200.00',
            'payment_mode' => BookingPaymentMode::Upi->value,
            'upi_provider' => 'gpay',
            'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
            'transaction_reference' => 'UPI-EXC-1200',
        ], $this->admin, true);

        // E. Other Office booking with bus_id = NULL (1500 -> LDR 150, Other Office 1350)
        $otherBooking = app(BookingService::class)->create([
            'booking_type' => BookingType::OtherOffice->value,
            'other_office_id' => $officeA->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => $today,
            'customer_name' => 'Vikram Singh',
            'customer_mobile' => '9829077788',
            'number_of_seats' => 3,
            'seat_numbers' => ['U1', 'U2', 'U3'],
            'fare_per_seat' => '500.00',
        ], $this->admin);

        // Partial Other Office settlement payment (500 -> Remaining 850)
        app(OtherOfficeLedgerService::class)->recordPayment($officeA->id, [
            'payment_date' => $today,
            'amount' => '500.00',
            'payment_mode' => BookingPaymentMode::BankTransfer->value,
            'transaction_reference' => 'NEFT-OO-500',
            'notes' => 'First counter settlement',
        ], $this->admin);

        // C. Daily Supply + Draft + Finalize + Owner Partial Payment + Reopen
        app(DailyBusSupplyService::class)->issue([
            'bus_id' => $bus->id,
            'issue_date' => $today,
            'supply_item_code' => SupplyItemCode::BedsheetSet->value,
            'quantity' => 1,
        ], $this->admin);

        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Last7Days->value,
        ], $this->admin);

        $this->assertStringStartsWith('VCH-9001-', $voucher->voucher_number);
        app(OwnerVoucherService::class)->finalize($voucher->id, $this->admin);

        app(OwnerLedgerService::class)->recordPayment([
            'bus_id' => $bus->id,
            'owner_id' => $owner->id,
            'owner_voucher_id' => $voucher->id,
            'payment_date' => $today,
            'amount' => '300.00',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'transaction_reference' => 'OWN-PART-300',
        ], $this->admin);

        // F. Expense (Rent 100) -> LDR Income = 200 + 50 + 150 = 400 -> Net Office Income = 300
        $rentCategory = OfficeExpenseCategory::firstOrFail();
        app(OfficeExpenseService::class)->create([
            'expense_date' => $today,
            'category_id' => $rentCategory->id,
            'description' => 'Counter Monthly Rent',
            'amount' => '100.00',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'paid_to' => 'Landlord',
        ], $this->admin);

        $analytics = app(DashboardAnalyticsService::class)->getSummary();
        $this->assertSame('4500.00', $analytics['gross_ticket_sales']);
        $this->assertSame('400.00', $analytics['ldr_commission_income']);
        $this->assertSame('2000.00', $analytics['office_collection']); // 1000 replacement + 1000 capped UPI; excludes 500 direct driver & 1200 superseded
        $this->assertSame('500.00', $analytics['direct_owner_receipts']);
        $this->assertSame('300.00', $analytics['net_office_income']);

        // Verify ALL Reports Tabs render real database records
        $this->actingAs($this->admin)
            ->get('/admin/reports?tab=income')
            ->assertOk()
            ->assertSee('Channel-Wise Earnings Summary')
            ->assertSee('Collection Mode Breakdown')
            ->assertSee('Profit, Expense &amp; Outflow Snapshot', false)
            ->assertSee('Customer Outstanding Balances')
            ->assertSee('Ramesh Bishnoi')
            ->assertSee('Corrected cash receipt count')
            ->assertSee('Customer Credits Report');

        $this->actingAs($this->admin)
            ->get('/admin/reports?tab=bookings')
            ->assertOk()
            ->assertSee('Passenger &amp; Seat Details Report', false)
            ->assertSee($direct->booking_reference)
            ->assertSee($agentBooking->booking_reference)
            ->assertSee($otherBooking->booking_reference)
            ->assertSee('External / No Bus');

        $this->actingAs($this->admin)
            ->get('/admin/reports?tab=owners')
            ->assertOk()
            ->assertSee('Ramawat Fleet')
            ->assertSee('RJ-19-PA-9001')
            ->assertSee($voucher->voucher_number);

        $this->actingAs($this->admin)
            ->get("/admin/reports?tab=others&other_office_id={$officeA->id}&oo_period=daily")
            ->assertOk()
            ->assertSee('Individual Other Office Commission')
            ->assertSee('Jain Travels Jaipur')
            ->assertSee($otherBooking->booking_reference)
            ->assertSee('1,350.00')
            ->assertSee('150.00')
            ->assertSee('NEFT-OO-500')
            ->assertSee('First counter settlement');

        $this->actingAs($this->admin)
            ->get('/admin/reports?tab=supplies')
            ->assertOk()
            ->assertSee('Bedsheet Set')
            ->assertSee('400.00');

        $this->actingAs($this->admin)
            ->get('/admin/reports?tab=expenses')
            ->assertOk()
            ->assertSee('Counter Monthly Rent')
            ->assertSee('300.00');

        // Verify Owner Voucher binary A4 PDF Download
        $voucherPdfResponse = $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers/{$voucher->id}/pdf")
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $voucherPdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $voucherPdfResponse->getContent());

        // Verify Owner Voucher PDF JSON DTO confidentiality remains enforced
        $pdfJson = $this->actingAs($this->admin)
            ->getJson("/admin/owner-vouchers/{$voucher->id}/pdf")
            ->assertOk()
            ->json('voucher_pdf');
        $this->assertArrayNotHasKey('gross_fare_total', $pdfJson);
        $this->assertArrayNotHasKey('ldr_commission_total', $pdfJson);
        $this->assertArrayNotHasKey('agent_commission_total', $pdfJson);

        // Verify Monthly Office Report binary A4 PDF Download
        $monthlyPdfResponse = $this->actingAs($this->admin)
            ->get('/admin/reports/monthly-office/pdf?year='.now()->year.'&month='.now()->month)
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $monthlyPdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $monthlyPdfResponse->getContent());

        // Verify Individual Other Office binary A4 PDF Download (Daily, Weekly, Monthly, Custom)
        $ooPdfResponse = $this->actingAs($this->admin)
            ->get("/admin/reports/other-office-individual/pdf?other_office_id={$officeA->id}&oo_period=custom&oo_from_date={$yesterday}&oo_to_date={$today}")
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ooPdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $ooPdfResponse->getContent());

        // D. Direct Booking Cancellation across Finalized Voucher preserves frozen supplies & removes cancelled ticket
        app(BookingService::class)->permanentDelete($direct->id, $this->admin);
        $voucher->refresh();
        $this->assertSame(OwnerVoucherStatus::Finalized, $voucher->workflow_status);
        $this->assertSame('1000.00', $voucher->gross_fare_total);
        $this->assertSame('400.00', $voucher->bedsheet_deduction_total);
        $this->assertSame('0.00', $voucher->direct_owner_receipts_total);
        $this->assertDatabaseHas('booking_deletion_logs', ['booking_reference' => $direct->booking_reference]);

        // E2. Other Office Booking deletion keeps Other Office payment anchored to officeA without contaminating Owner Ledger
        app(BookingService::class)->permanentDelete($otherBooking->id, $this->admin);
        $afterDeleteOo = app(OtherOfficeLedgerService::class)->getLedgerSummary($officeA->id);
        $this->assertSame('0.00', $afterDeleteOo['payable']);
        $this->assertSame('500.00', $afterDeleteOo['paid']);
        $this->assertSame('500.00', $afterDeleteOo['credit']);

        $this->assertSame(1, $officeB->is_active ? 1 : 0);
    }

    public function test_count_only_bookings_and_bus_route_assignment_work_across_master_and_booking_screens(): void
    {
        $owner = BusOwner::create(['name' => 'Jodhpur Fleet Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-RT-4455', 'is_active' => true]);
        $phalodi = City::where('name', 'PHALODI')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        // Create route and assign Bus directly from Routes screen
        $this->actingAs($this->admin)
            ->post('/admin/routes', [
                'from_city_id' => $phalodi->id,
                'to_city_id' => $jaipur->id,
                'bus_ids' => [$bus->id],
            ])
            ->assertRedirect();

        $route = TravelRoute::where('origin_city', 'PHALODI')->where('destination_city', 'JAIPUR')->firstOrFail();
        $this->assertSame($route->id, $bus->fresh()->current_route_id);

        // Verify Routes, Buses, Daily Supplies & Booking Create reflect assigned route and count-only UI
        $this->actingAs($this->admin)->get('/admin/routes')->assertOk()->assertSee('Running Buses')->assertSee('RJ-19-RT-4455');
        $this->actingAs($this->admin)->get('/admin/buses')->assertOk()->assertSee($route->route_name);
        $this->actingAs($this->admin)->get('/admin/daily-supplies')->assertOk()->assertSee($route->route_name);
        $this->actingAs($this->admin)
            ->get('/admin/bookings/create')
            ->assertOk()
            ->assertSee('Number of Sleepers / Seats')
            ->assertSee('Sitting (Per Customer)')
            ->assertSee($route->route_name)
            ->assertDontSee('Add custom seats');

        // Count-only booking #1 (3 tickets x 750 = 2250, NO seat_numbers array sent)
        $this->actingAs($this->admin)
            ->post('/admin/bookings', [
                'booking_type' => BookingType::DirectOffice->value,
                'bus_id' => $bus->id,
                'from_city_id' => $phalodi->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => date('Y-m-d'),
                'customer_name' => 'Count Only Pax 1',
                'customer_mobile' => '9829099111',
                'number_of_seats' => 3,
                'fare_per_seat' => '750.00',
                'payment_option' => 'cash',
            ])
            ->assertRedirect();

        $b1 = \App\Models\Booking::where('customer_name', 'Count Only Pax 1')->firstOrFail();
        $this->assertSame('2250.00', $b1->total_fare);
        $this->assertSame('3 Ticket(s)', $b1->seat_numbers_summary);
        $this->assertCount(3, $b1->seats);

        // Count-only booking #2 on same bus/date/route allocates T-4, T-5 cleanly with no slot collision
        $this->actingAs($this->admin)
            ->post('/admin/bookings', [
                'booking_type' => BookingType::DirectOffice->value,
                'bus_id' => $bus->id,
                'from_city_id' => $phalodi->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => date('Y-m-d'),
                'customer_name' => 'Count Only Pax 2',
                'customer_mobile' => '9829099222',
                'number_of_seats' => 2,
                'fare_per_seat' => '750.00',
                'payment_option' => 'cash',
            ])
            ->assertRedirect();

        $b2 = \App\Models\Booking::where('customer_name', 'Count Only Pax 2')->firstOrFail();
        $this->assertSame('1500.00', $b2->total_fare);
        $this->assertCount(2, $b2->seats);
        $this->assertEqualsCanonicalizing(['T-4', 'T-5'], $b2->seats->pluck('seat_number')->all());
    }

    public function test_pre_voucher_owner_advance_with_collector_name_shows_in_upcoming_voucher_and_deducts_on_creation(): void
    {
        $owner = BusOwner::create(['name' => 'Ramawat Travels Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-AD-1000', 'is_active' => true]);
        $phalodi = City::where('name', 'PHALODI')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        // Direct Office booking on Dec 28: ₹20,000 gross -> LDR ₹2,000 -> Net Owner Payable ₹18,000
        app(BookingService::class)->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $bus->id,
            'from_city_id' => $phalodi->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => '2026-12-28',
            'customer_name' => 'Booking Dec 28',
            'customer_mobile' => '9829088800',
            'number_of_seats' => 10,
            'fare_per_seat' => '2000.00',
        ], $this->admin);

        // Dec 25: Record ₹10,000 advance before Dec 30 voucher exists, with collector name
        $this->actingAs($this->admin)
            ->post('/admin/owner-payments', [
                'bus_id' => $bus->id,
                'payment_date' => '2026-12-25',
                'amount' => '10000.00',
                'payment_mode' => BookingPaymentMode::Cash->value,
                'collected_by_name' => 'Ramesh Kumar',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get('/admin/owner-payments')
            ->assertOk()
            ->assertSee('RJ-19-AD-1000')
            ->assertSee('Ramesh Kumar')
            ->assertSee('25 Dec 2026')
            ->assertSee('Upcoming Voucher Advance')
            ->assertSee('10,000.00');

        // Dec 30 Preview includes 25 Dec ₹10,000 entry & collector name
        $this->actingAs($this->admin)
            ->postJson('/admin/owner-vouchers/preview', [
                'bus_id' => $bus->id,
                'period_type' => OwnerVoucherPeriod::Custom->value,
                'period_start_date' => '2026-12-21',
                'period_end_date' => '2026-12-30',
            ])
            ->assertOk()
            ->assertJsonPath('preview.net_owner_payable', '18000.00')
            ->assertJsonPath('preview.earlier_owner_payments_total', '10000.00')
            ->assertJsonPath('preview.remaining_payable', '8000.00')
            ->assertJsonPath('preview.earlier_payment_items.0.payment_date', '2026-12-25')
            ->assertJsonPath('preview.earlier_payment_items.0.collected_by_name', 'Ramesh Kumar');

        // Create Draft Voucher for Dec 21..Dec 30: Draft view & PDF DTO show advance row & deduct ₹10,000 immediately
        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Custom->value,
            'period_start_date' => '2026-12-21',
            'period_end_date' => '2026-12-30',
        ], $this->admin);

        $this->assertSame('10000.00', $voucher->earlier_owner_payments_total);
        $this->assertSame('8000.00', $voucher->remaining_payable);

        $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers/{$voucher->id}")
            ->assertOk()
            ->assertSee('25 Dec 2026')
            ->assertSee('Ramesh Kumar')
            ->assertSee('Advance (Auto-Deducted)')
            ->assertSee('10,000.00')
            ->assertSee('8,000.00');

        // Finalize attaches the 25 Dec advance without creating duplicate records
        $this->actingAs($this->admin)
            ->post("/admin/owner-vouchers/{$voucher->id}/finalize")
            ->assertRedirect();

        $voucher->refresh();
        $this->assertSame(1, \App\Models\OwnerPayment::where('bus_id', $bus->id)->count());
        $this->assertSame('8000.00', $voucher->remaining_payable);
        $this->assertSame($voucher->id, \App\Models\OwnerPayment::where('bus_id', $bus->id)->value('owner_voucher_id'));

        $pdfJson = $this->actingAs($this->admin)
            ->getJson("/admin/owner-vouchers/{$voucher->id}/pdf")
            ->assertOk()
            ->json('voucher_pdf');
        $this->assertSame('Ramesh Kumar', $pdfJson['previous_payments'][0]['collected_by_name']);
        $this->assertSame('2026-12-25', $pdfJson['previous_payments'][0]['payment_date']);
    }

    public function test_agent_custom_deduction_keeps_ldr_five_percent_and_deducts_extra_from_owner_share(): void
    {
        $owner = BusOwner::create(['name' => 'Mahadev Bus Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-AG-0700', 'is_active' => true]);
        $agent = TravelAgent::create(['name' => 'MAHADEV TRAVELS TEST', 'is_active' => true]);
        $phalodi = City::where('name', 'PHALODI')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/admin/bookings/create')
            ->assertOk()
            ->assertSee('Agent Kept / Deducted Amount')
            ->assertSee('Office Net Cash');

        // Reject agent_commission_amount exceeding Total Fare - 5% LDR (700 - 35 = 665)
        $this->actingAs($this->admin)
            ->from('/admin/bookings/create')
            ->post('/admin/bookings', [
                'booking_type' => BookingType::Agent->value,
                'bus_id' => $bus->id,
                'travel_agent_id' => $agent->id,
                'from_city_id' => $phalodi->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => date('Y-m-d'),
                'customer_name' => 'Invalid Overcut',
                'customer_mobile' => '9829000700',
                'number_of_seats' => 1,
                'fare_per_seat' => '700.00',
                'agent_commission_amount' => '680.00',
            ])
            ->assertSessionHasErrors('agent_commission_amount');

        // Exact Mahadev Travels case: ₹700 ticket, Agent kept ₹100 (₹30 extra) -> LDR ₹35 (5%), Agent ₹100, Owner ₹565
        $this->actingAs($this->admin)
            ->post('/admin/bookings', [
                'booking_type' => BookingType::Agent->value,
                'bus_id' => $bus->id,
                'travel_agent_id' => $agent->id,
                'from_city_id' => $phalodi->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => date('Y-m-d'),
                'customer_name' => 'Mahadev Ticket Pax',
                'customer_mobile' => '9829000701',
                'number_of_seats' => 1,
                'fare_per_seat' => '700.00',
                'agent_commission_amount' => '100.00',
                'payment_option' => 'cash',
            ])
            ->assertRedirect();

        $booking = \App\Models\Booking::where('customer_name', 'Mahadev Ticket Pax')->firstOrFail();
        $this->assertSame('700.00', $booking->total_fare);
        $this->assertSame('5.00', $booking->ldr_commission_rate);
        $this->assertSame('35.00', $booking->ldr_commission_amount);
        $this->assertSame('100.00', $booking->agent_commission_amount);
        $this->assertSame('565.00', $booking->owner_payable_before_supplies);

        // Booking detail page & Owner Voucher both reflect exact ₹565 owner payable
        $this->actingAs($this->admin)
            ->get("/admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertSee('Net From Agent')
            ->assertSee('600.00')
            ->assertSee('565.00');

        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Last7Days->value,
        ], $this->admin);

        $this->assertStringStartsWith('VCH-0700-', $voucher->voucher_number);
        $this->assertSame('35.00', $voucher->ldr_commission_total);
        $this->assertSame('100.00', $voucher->agent_commission_total);
        $this->assertSame('565.00', $voucher->net_owner_payable);
        $this->assertSame('565.00', $voucher->remaining_payable);
    }

    public function test_sitting_per_customer_pricing_allocates_seats_and_bills_by_passenger_count(): void
    {
        $owner = BusOwner::create(['name' => 'Sleeper Sitting Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-SL-0900', 'is_active' => true]);
        $phalodi = City::where('name', 'PHALODI')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/admin/bookings/create')
            ->assertOk()
            ->assertSee('Sitting (Per Customer)');

        // 2 Sleepers allocated, 3 persons sitting @ ₹300/person = ₹900 total fare (10% LDR = ₹90, 90% Owner = ₹810)
        $this->actingAs($this->admin)
            ->post('/admin/bookings', [
                'booking_type' => BookingType::DirectOffice->value,
                'bus_id' => $bus->id,
                'from_city_id' => $phalodi->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => date('Y-m-d'),
                'customer_name' => 'Sitting Family Group',
                'customer_mobile' => '9829000900',
                'seat_type' => 'sitting',
                'number_of_seats' => 2,
                'passenger_count' => 3,
                'fare_per_seat' => '300.00',
                'payment_option' => 'cash',
            ])
            ->assertRedirect();

        $booking = \App\Models\Booking::where('customer_name', 'Sitting Family Group')->firstOrFail();
        $this->assertSame(2, $booking->number_of_seats);
        $this->assertCount(2, $booking->seats);
        $this->assertSame('300.00', $booking->fare_per_seat);
        $this->assertSame('900.00', $booking->total_fare);
        $this->assertSame('90.00', $booking->ldr_commission_amount);
        $this->assertSame('810.00', $booking->owner_payable_before_supplies);
        $this->assertStringContainsString('2 Sitting (3 Pax', $booking->seat_numbers_summary);

        // Edit page loads Sitting mode & updates to 4 passengers @ ₹300 = ₹1,200 cleanly
        $this->actingAs($this->admin)->get("/admin/bookings/{$booking->id}/edit")->assertOk();
        $this->actingAs($this->admin)
            ->patch("/admin/bookings/{$booking->id}", [
                'seat_type' => 'sitting',
                'number_of_seats' => 2,
                'passenger_count' => 4,
                'fare_per_seat' => '300.00',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(2, $booking->number_of_seats);
        $this->assertSame('1200.00', $booking->total_fare);
        $this->assertSame('120.00', $booking->ldr_commission_amount);
        $this->assertSame('1080.00', $booking->owner_payable_before_supplies);

        // Add 2 Sleeper seats + check Voucher Preview & Owner-Facing View show "2 sleeper / 4 seats" instead of "trips"
        app(BookingService::class)->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $bus->id,
            'from_city_id' => $phalodi->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => date('Y-m-d'),
            'customer_name' => 'Sleeper Pair',
            'customer_mobile' => '9829000901',
            'seat_type' => 'sleeper',
            'number_of_seats' => 2,
            'fare_per_seat' => '700.00',
        ], $this->admin);

        $this->actingAs($this->admin)
            ->postJson('/admin/owner-vouchers/preview', [
                'bus_id' => $bus->id,
                'period_type' => OwnerVoucherPeriod::Last7Days->value,
            ])
            ->assertOk()
            ->assertJsonPath('preview.sleeper_seats_count', 4)
            ->assertJsonPath('preview.sitting_seats_count', 0)
            ->assertJsonPath('preview.total_seats_count', 4);

        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Last7Days->value,
        ], $this->admin);

        $this->assertStringStartsWith('VCH-0900-', $voucher->voucher_number);

        $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers/{$voucher->id}")
            ->assertOk()
            ->assertSee('Sleeper / Sitting')
            ->assertSee('4 sleepers')
            ->assertDontSee('4 sitting')
            ->assertSee($bus->bus_number)
            ->assertDontSee('Trips / Seats')
            ->assertDontSee('PHALODI - JAIPUR');

        $pdfResp = $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers/{$voucher->id}/pdf")
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());
    }
}
