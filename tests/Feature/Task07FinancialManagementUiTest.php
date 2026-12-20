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
use App\Models\OfficeExpense;
use App\Models\OfficeExpenseCategory;
use App\Models\OtherOffice;
use App\Models\OwnerVoucher;
use App\Models\Route as TravelRoute;
use App\Models\TravelAgent;
use App\Models\User;
use App\Services\BookingPaymentService;
use App\Services\BookingService;
use App\Services\DailyBusSupplyService;
use App\Services\OtherOfficeLedgerService;
use App\Services\OwnerLedgerService;
use App\Services\OwnerVoucherService;
use Database\Seeders\CitySeeder;
use Database\Seeders\OfficeExpenseCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SupplyItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Task07FinancialManagementUiTest extends TestCase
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

    public function test_unauthorized_users_cannot_access_task_07_financial_endpoints(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('Accounts Staff');

        $this->actingAs($staff)->get('/admin/owner-ledgers')->assertForbidden();
        $this->actingAs($staff)->get('/admin/owner-vouchers')->assertForbidden();
        $this->actingAs($staff)->get('/admin/owner-payments')->assertForbidden();
        $this->actingAs($staff)->get('/admin/other-office-ledgers')->assertForbidden();
        $this->actingAs($staff)->get('/admin/other-office-payments')->assertForbidden();
        $this->actingAs($staff)->get('/admin/office-expenses')->assertForbidden();
        $this->actingAs($staff)->get('/admin/reports')->assertForbidden();
    }

    public function test_owner_ledger_and_voucher_ui_screens_render_filters_breakdowns_and_preserve_pdf_confidentiality(): void
    {
        $owner = BusOwner::create(['name' => 'Mahendra Travels Owner', 'phone' => '9829000011', 'is_active' => true]);
        $otherOwner = BusOwner::create(['name' => 'Hidden Owner', 'phone' => '9829000022', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-PA-7701', 'is_active' => true]);
        $agent = TravelAgent::create(['name' => 'Sardarpura Agent', 'is_active' => true]);

        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();
        TravelRoute::create([
            'route_name' => 'JODHPUR - JAIPUR',
            'origin_city' => 'JODHPUR',
            'destination_city' => 'JAIPUR',
            'is_active' => true,
        ]);

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // 1. Direct Office booking: Gross 2000 -> LDR 200 (10%), Owner 1800 (90%)
        $directBooking = app(BookingService::class)->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $bus->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => $today,
            'customer_name' => 'Karan Mehta',
            'customer_mobile' => '9829011122',
            'number_of_seats' => 2,
            'seat_numbers' => ['L1', 'L2'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        // Agent booking on previous day: 2 distinct trips total -> Gross 1000 -> LDR 50 (5%), Agent 100 (10%), Owner 850 (85%)
        $agentBooking = app(BookingService::class)->create([
            'booking_type' => BookingType::Agent->value,
            'bus_id' => $bus->id,
            'travel_agent_id' => $agent->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => $yesterday,
            'customer_name' => 'Sunita Jain',
            'customer_mobile' => '9829011133',
            'number_of_seats' => 1,
            'seat_numbers' => ['L3'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        // Direct Owner/Driver receipt ₹500 reduces Office-to-Owner Transfer Due without counting as Office Collection
        app(BookingPaymentService::class)->recordPayment($directBooking->id, [
            'payment_date' => $today,
            'amount' => '500.00',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'collection_channel' => BookingCollectionChannel::DirectOwnerDriver->value,
        ], $this->admin);

        // Daily supply deduction: Bedsheet 400
        app(DailyBusSupplyService::class)->issue([
            'bus_id' => $bus->id,
            'issue_date' => $today,
            'supply_item_code' => SupplyItemCode::BedsheetSet->value,
            'quantity' => 1,
        ], $this->admin);

        // Earlier Owner Payment: ₹250
        $preVoucherPayment = app(OwnerLedgerService::class)->recordPayment([
            'owner_id' => $owner->id,
            'bus_id' => $bus->id,
            'payment_date' => $today,
            'amount' => '250.00',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'transaction_reference' => 'PRE-VCH-01',
        ], $this->admin);

        // Daily Supplies UI uses Master Data Bus dropdown only (no owner select / raw bus input)
        $this->actingAs($this->admin)
            ->get('/admin/daily-supplies')
            ->assertOk()
            ->assertSee('Select Bus Number (Master Data)')
            ->assertSee('RJ-19-PA-7701')
            ->assertSee('Mahendra Travels Owner')
            ->assertDontSee('Select Bus Owner')
            ->assertDontSee('Bus no. RJ19 PX 0000');

        // Owner Ledger Index with search filter
        $this->actingAs($this->admin)
            ->get('/admin/owner-ledgers?search=Mahendra')
            ->assertOk()
            ->assertSee('Mahendra Travels Owner')
            ->assertSee('3,000.00')
            ->assertDontSee('Hidden Owner');

        // Owner Ledger Show with bus breakdown, date filter & payment history
        $this->actingAs($this->admin)
            ->get("/admin/owner-ledgers/{$owner->id}?bus_id={$bus->id}&from_date={$yesterday}&to_date={$today}")
            ->assertOk()
            ->assertSee('Bus-Wise Ledger Breakdown')
            ->assertSee('RJ-19-PA-7701')
            ->assertSee('3,000.00')
            ->assertSee('Recent Owner Payments')
            ->assertSee($preVoucherPayment->payment_reference)
            ->assertSee('250.00');

        // Voucher preview endpoint returns expanded Task 07 breakdown fields
        $this->actingAs($this->admin)
            ->postJson('/admin/owner-vouchers/preview', [
                'bus_id' => $bus->id,
                'period_type' => OwnerVoucherPeriod::Last7Days->value,
            ])
            ->assertOk()
            ->assertJsonPath('preview.total_trips_count', 2)
            ->assertJsonPath('preview.total_seats_count', 3)
            ->assertJsonPath('preview.gross_fare_total', '3000.00')
            ->assertJsonPath('preview.ldr_commission_total', '250.00')
            ->assertJsonPath('preview.agent_commission_total', '100.00')
            ->assertJsonPath('preview.direct_owner_receipts_total', '500.00')
            ->assertJsonPath('preview.earlier_owner_payments_total', '250.00')
            ->assertJsonPath('preview.remaining_payable', '1500.00');

        // Create Draft Voucher -> Show page -> Finalize -> Record payout -> Reopen without duplicating payments
        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Last7Days->value,
        ], $this->admin);

        $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers?search={$voucher->voucher_number}&workflow_status=draft&settlement_status=not_settled")
            ->assertOk()
            ->assertSee($voucher->voucher_number)
            ->assertSee('3,000.00');

        $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers/{$voucher->id}")
            ->assertOk()
            ->assertSee('Included Voucher Bookings')
            ->assertSee($directBooking->booking_reference)
            ->assertSee($agentBooking->booking_reference)
            ->assertSee('Linked Owner Payments')
            ->assertSee('Owner-Facing Voucher View')
            ->assertSee('Internal Commissions Hidden');

        // Finalize via HTTP
        $this->actingAs($this->admin)
            ->post("/admin/owner-vouchers/{$voucher->id}/finalize")
            ->assertRedirect();
        $voucher->refresh();
        $this->assertSame(OwnerVoucherStatus::Finalized, $voucher->workflow_status);

        // Record voucher-linked payout via OwnerPaymentController
        $this->actingAs($this->admin)
            ->post('/admin/owner-payments', [
                'bus_id' => $bus->id,
                'owner_id' => $owner->id,
                'owner_voucher_id' => $voucher->id,
                'payment_date' => $today,
                'amount' => '500.00',
                'payment_mode' => BookingPaymentMode::BankTransfer->value,
                'transaction_reference' => 'VCH-PAY-02',
            ])
            ->assertRedirect();

        $voucher->refresh();
        $this->assertSame('1000.00', $voucher->remaining_payable);

        // Show updated linked payments on voucher detail page
        $this->actingAs($this->admin)
            ->get("/admin/owner-vouchers/{$voucher->id}")
            ->assertOk()
            ->assertSee('VCH-PAY-02');

        // Owner PDF DTO JSON keeps internal commissions hidden
        $pdfJson = $this->actingAs($this->admin)
            ->getJson("/admin/owner-vouchers/{$voucher->id}/pdf")
            ->assertOk()
            ->json('voucher_pdf');

        $this->assertArrayNotHasKey('gross_fare_total', $pdfJson);
        $this->assertArrayNotHasKey('ldr_commission_total', $pdfJson);
        $this->assertArrayNotHasKey('agent_commission_total', $pdfJson);

        // Reopening voucher must preserve earlier owner payments without duplication
        $this->actingAs($this->admin)
            ->post("/admin/owner-vouchers/{$voucher->id}/reopen", [
                'reopen_reason' => 'Verify payment preservation on reopen',
            ])
            ->assertRedirect();

        $voucher->refresh();
        $this->assertSame(OwnerVoucherStatus::Reopened, $voucher->workflow_status);
        $this->assertSame(2, $owner->ownerPayments()->count());
        $this->assertSame('1000.00', $voucher->remaining_payable);
    }

    public function test_other_office_ledger_expenses_dashboard_and_reports_render_and_isolate_finances(): void
    {
        $officeA = OtherOffice::create(['office_name' => 'Jain Travels Jaipur', 'is_active' => true, 'is_settled' => false]);
        $officeB = OtherOffice::create(['office_name' => 'Bikaner Counter', 'is_active' => true, 'is_settled' => true]);
        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();
        $today = date('Y-m-d');

        // Other Office booking (bus_id = null, manual route, 10% LDR, 90% Other Office)
        $otherBooking = app(BookingService::class)->create([
            'booking_type' => BookingType::OtherOffice->value,
            'other_office_id' => $officeA->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => $today,
            'customer_name' => 'Pooja Verma',
            'customer_mobile' => '9829022233',
            'number_of_seats' => 1,
            'seat_numbers' => ['U1'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        // Pay ₹1,100 -> Payable 900, Paid 1100, Remaining 0, Credit 200
        app(OtherOfficeLedgerService::class)->recordPayment($officeA->id, [
            'payment_date' => $today,
            'amount' => '1100.00',
            'payment_mode' => BookingPaymentMode::Upi->value,
            'upi_provider' => 'gpay',
            'transaction_reference' => 'OO-UPI-1100',
        ], $this->admin);

        // Index with search & is_settled filters
        $this->actingAs($this->admin)
            ->get('/admin/other-office-ledgers?search=Jain&is_settled=0')
            ->assertOk()
            ->assertSee('Jain Travels Jaipur')
            ->assertDontSee('Bikaner Counter');

        // Toggle is_settled manually must NOT change monetary credit balance (200.00)
        $this->actingAs($this->admin)
            ->patch("/admin/other-offices/{$officeA->id}/settled", ['is_settled' => true])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get("/admin/other-office-ledgers/{$officeA->id}?from_date={$today}&to_date={$today}")
            ->assertOk()
            ->assertSee('Other Office Bookings')
            ->assertSee($otherBooking->booking_reference)
            ->assertSee('900.00')
            ->assertSee('1,100.00')
            ->assertSee('200.00')
            ->assertSee('OO-UPI-1100');

        // Record & update & delete Office Expense through HTTP
        $category = OfficeExpenseCategory::firstOrFail();
        $this->actingAs($this->admin)
            ->post('/admin/office-expenses', [
                'expense_date' => $today,
                'category_id' => $category->id,
                'description' => 'Counter Tea and Snacks',
                'amount' => '40.00',
                'payment_mode' => BookingPaymentMode::Cash->value,
                'paid_to' => 'Sharma Stall',
            ])
            ->assertRedirect();

        $expense = OfficeExpense::query()->where('description', 'Counter Tea and Snacks')->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/admin/office-expenses')
            ->assertOk()
            ->assertSee('Counter Tea and Snacks')
            ->assertSee('40.00');

        $this->actingAs($this->admin)
            ->patch("/admin/office-expenses/{$expense->id}", [
                'expense_date' => $today,
                'category_id' => $category->id,
                'description' => 'Updated Counter Snacks',
                'amount' => '60.00',
                'payment_mode' => BookingPaymentMode::Cash->value,
            ])
            ->assertRedirect();

        // Dashboard and Reports render Net Office Income = LDR commission (100.00) - Office Expenses (60.00) = 40.00
        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Net Office Income')
            ->assertSee('40.00');

        $this->actingAs($this->admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Owner Settlements')
            ->assertSee('Other Office Settlements');

        $this->actingAs($this->admin)
            ->get('/admin/reports/expenses-net-income')
            ->assertOk()
            ->assertSee('40.00');

        $this->actingAs($this->admin)
            ->delete("/admin/office-expenses/{$expense->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('office_expenses', ['id' => $expense->id]);
    }
}
