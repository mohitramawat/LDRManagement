<?php

namespace Tests\Feature;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\OwnerVoucherPeriod;
use App\Enums\OwnerVoucherStatus;
use App\Models\Booking;
use App\Models\BookingDeletionLog;
use App\Models\BookingPayment;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\City;
use App\Models\CustomerCredit;
use App\Models\DailyBusSupply;
use App\Models\OfficeExpense;
use App\Models\OfficeExpenseCategory;
use App\Models\OtherOffice;
use App\Models\OtherOfficePayment;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Models\Route as TravelRoute;
use App\Models\SupplyItem;
use App\Models\TravelAgent;
use App\Models\User;
use App\Services\BookingPaymentService;
use App\Services\BookingService;
use App\Services\OtherOfficeLedgerService;
use App\Services\OwnerVoucherService;
use Database\Seeders\CitySeeder;
use Database\Seeders\OfficeExpenseCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SupplyItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Tests\TestCase;

class Task04AdminAuthorizationAndHttpTest extends TestCase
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

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_unauthenticated_and_non_admin_requests_are_rejected_and_policies_enforce_single_admin(): void
    {
        $owner = BusOwner::create(['name' => 'Test Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-14-AA-1001', 'is_active' => true]);
        $otherOffice = OtherOffice::create(['office_name' => 'Partner Travels', 'is_active' => true, 'is_settled' => false]);

        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        $booking = app(BookingService::class)->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $bus->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => '2026-10-15',
            'customer_name' => 'Mahesh Sharma',
            'customer_mobile' => '9829011111',
            'number_of_seats' => 1,
            'seat_numbers' => ['L1'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        $payment = app(BookingPaymentService::class)->recordPayment($booking->id, [
            'amount' => '500.00',
            'payment_date' => '2026-10-15',
            'payment_mode' => BookingPaymentMode::Cash->value,
            'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
        ], $this->admin)['payment'];

        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Custom->value,
            'period_start_date' => '2026-10-01',
            'period_end_date' => '2026-10-31',
        ], $this->admin);

        // Unauthenticated
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->getJson('/admin/dashboard')->assertUnauthorized();
        $this->postJson('/admin/bookings', [])->assertUnauthorized();

        // Dormant staff roles + roleless user must all be rejected (403)
        foreach ([null, 'Booking Staff', 'Accounts Staff'] as $roleName) {
            $nonAdmin = User::factory()->create();
            if ($roleName !== null) {
                $nonAdmin->assignRole($roleName);
            }

            $this->actingAs($nonAdmin)->getJson('/admin/dashboard')->assertForbidden();
            $this->actingAs($nonAdmin)->postJson('/admin/cities', ['name' => 'UDAIPUR'])->assertForbidden();
            $this->actingAs($nonAdmin)->deleteJson("/admin/bookings/{$booking->id}")->assertForbidden();
            $this->actingAs($nonAdmin)->postJson("/admin/owner-vouchers/{$voucher->id}/finalize")->assertForbidden();
            $this->actingAs($nonAdmin)->postJson("/admin/owner-vouchers/{$voucher->id}/reopen")->assertForbidden();
            $this->actingAs($nonAdmin)->getJson("/admin/owner-vouchers/{$voucher->id}/pdf")->assertForbidden();
            $this->actingAs($nonAdmin)->patchJson("/admin/other-offices/{$otherOffice->id}/settled", ['is_settled' => true])->assertForbidden();

            $this->assertFalse(Gate::forUser($nonAdmin)->allows('permanentDelete', $booking));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('finalize', $voucher));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('reopen', $voucher));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('exportPdf', $voucher));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('confirmExcess', CustomerCredit::class));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('toggleSettled', $otherOffice));
            $this->assertFalse(Gate::forUser($nonAdmin)->allows('reverse', $payment));
        }

        // Admin passes Gate checks
        $this->assertTrue(Gate::forUser($this->admin)->allows('permanentDelete', $booking));
        $this->assertTrue(Gate::forUser($this->admin)->allows('finalize', $voucher));
        $this->assertTrue(Gate::forUser($this->admin)->allows('reopen', $voucher));
        $this->assertTrue(Gate::forUser($this->admin)->allows('exportPdf', $voucher));
        $this->assertTrue(Gate::forUser($this->admin)->allows('confirmExcess', CustomerCredit::class));
        $this->assertTrue(Gate::forUser($this->admin)->allows('toggleSettled', $otherOffice));
        $this->assertTrue(Gate::forUser($this->admin)->allows('reverse', $payment));
    }

    public function test_admin_can_manage_master_data_and_city_master_crud(): void
    {
        $this->actingAs($this->admin);

        // City Master CRUD (preserves 52 seeded + allows new Admin city, rejects case-insensitive duplicate)
        $this->getJson('/admin/cities')->assertOk();
        $this->postJson('/admin/cities', ['name' => 'jodhpur'])->assertUnprocessable()->assertJsonValidationErrors('name');

        $cityResponse = $this->postJson('/admin/cities', ['name' => 'UDAIPUR'])->assertCreated();
        $newCityId = $cityResponse->json('city.id');
        $this->patchJson("/admin/cities/{$newCityId}", ['name' => 'UDAIPUR CITY'])->assertOk();

        // Owner & Bus CRUD
        $ownerResp = $this->postJson('/admin/bus-owners', [
            'name' => 'Ramawat Fleet Owner',
            'phone' => '9829000001',
        ])->assertCreated();
        $ownerId = $ownerResp->json('owner.id');

        $busResp = $this->postJson('/admin/buses', [
            'owner_id' => $ownerId,
            'bus_number' => 'RJ-14-PC-9901',
        ])->assertCreated();
        $busId = $busResp->json('bus.id');

        $this->getJson("/admin/buses/{$busId}")->assertOk()->assertJsonPath('bus.bus_number', 'RJ-14-PC-9901');
        $this->patchJson("/admin/buses/{$busId}", ['bus_number' => 'RJ-14-PC-9902'])->assertOk()->assertJsonPath('bus.bus_number', 'RJ-14-PC-9902');

        // Route CRUD (same from & to rejected)
        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        $this->postJson('/admin/routes', [
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jodhpur->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('to_city_id');

        $routeResp = $this->postJson('/admin/routes', [
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
        ])->assertCreated();
        $routeId = $routeResp->json('route.id');
        $this->patchJson("/admin/routes/{$routeId}", ['is_active' => true])->assertOk();

        // Agent & Other Office CRUD
        $agentResp = $this->postJson('/admin/travel-agents', ['name' => 'Marwar Agent'])->assertCreated();
        $this->patchJson('/admin/travel-agents/'.$agentResp->json('travel_agent.id'), ['phone' => '9829000022'])->assertOk();

        $officeResp = $this->postJson('/admin/other-offices', ['office_name' => 'Surya Travels'])->assertCreated();
        $this->patchJson('/admin/other-offices/'.$officeResp->json('other_office.id'), ['contact_person' => 'Suresh'])->assertOk();
    }

    public function test_booking_validation_crud_payments_credits_supplies_vouchers_ledgers_expenses_and_reports(): void
    {
        $this->actingAs($this->admin);

        $owner = BusOwner::create(['name' => 'Ramawat Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-PA-5501', 'is_active' => true]);
        $otherOffice = OtherOffice::create(['office_name' => 'External Counter', 'is_active' => true, 'is_settled' => false]);
        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();
        $ajmer = City::where('name', 'AJMER')->firstOrFail();

        // Reject missing bus, inactive city, same from/to, and prohibited passenger_notes
        $this->postJson('/admin/bookings', [
            'booking_type' => 'direct_office',
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jodhpur->id,
            'travel_date' => '2026-11-10',
            'customer_name' => 'Test',
            'customer_mobile' => '9999999999',
            'passenger_notes' => 'Should be prohibited',
            'number_of_seats' => 1,
            'seat_numbers' => ['U1'],
            'fare_per_seat' => 800,
        ])->assertUnprocessable()->assertJsonValidationErrors(['bus_id', 'to_city_id', 'passenger_notes']);

        // Create Direct Office booking (2 seats x 1000 = 2000; 10% LDR = 200, Owner = 1800)
        $bookingResp = $this->postJson('/admin/bookings', [
            'booking_type' => 'direct_office',
            'bus_id' => $bus->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => '2026-11-10',
            'customer_name' => 'Ramesh Bohra',
            'customer_mobile' => '9829098290',
            'number_of_seats' => 2,
            'seat_numbers' => ['L1', 'L2'],
            'fare_per_seat' => '1000.00',
        ])->assertCreated();
        $bookingId = $bookingResp->json('booking.id');
        $routeId = $bookingResp->json('booking.route_id');

        $this->assertSame('2000.00', $bookingResp->json('booking.total_fare'));
        $this->assertSame('200.00', $bookingResp->json('booking.ldr_commission_amount'));
        $this->assertSame('1800.00', $bookingResp->json('booking.owner_payable_before_supplies'));

        // Occupied seats endpoint
        $this->getJson("/admin/bookings/occupied-seats?bus_id={$bus->id}&travel_date=2026-11-10&route_id={$routeId}")
            ->assertOk()
            ->assertJson(['occupied_seats' => ['L1', 'L2']]);

        // Other Office booking (no bus_id, manual route; strictly isolated from Owner Ledger)
        $this->postJson('/admin/bookings', [
            'booking_type' => 'other_office',
            'origin_city' => 'Phalodi Junction',
            'destination_city' => 'Ajmer Bypass',
            'other_office_id' => $otherOffice->id,
            'travel_date' => '2026-11-10',
            'customer_name' => 'Partner Passenger',
            'customer_mobile' => '9829012345',
            'number_of_seats' => 1,
            'seat_numbers' => ['L1'],
            'fare_per_seat' => '1000.00',
        ])->assertCreated()
            ->assertJsonPath('booking.bus_id', null)
            ->assertJsonPath('booking.owner_id', null);

        // Payment installment + reversal/replacement + excess confirmation credit
        $payResp = $this->postJson("/admin/bookings/{$bookingId}/payments", [
            'amount' => '1200.00',
            'payment_date' => '2026-11-10',
            'payment_mode' => 'upi',
            'upi_provider' => 'gpay',
            'collection_channel' => 'office_agency',
            'transaction_reference' => 'UTR-111',
        ])->assertCreated();
        $paymentId = $payResp->json('payment.id');

        $this->postJson("/admin/booking-payments/{$paymentId}/reverse", [
            'new_amount' => '1000.00',
            'payment_date' => '2026-11-10',
            'payment_mode' => 'upi',
            'upi_provider' => 'phonepe',
            'collection_channel' => 'office_agency',
            'correction_reason' => 'Wrong entered amount',
        ])->assertCreated();

        $excessResp = $this->postJson("/admin/bookings/{$bookingId}/customer-credits/confirm-excess", [
            'amount' => '1300.00',
            'payment_date' => '2026-11-11',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'confirm_excess_credit' => true,
        ])->assertCreated();
        $creditId = $excessResp->json('credit.id');
        $this->assertSame('300.00', $excessResp->json('credit.credit_amount'));

        $this->patchJson("/admin/customer-credits/{$creditId}/resolve", ['notes' => 'Settled with customer'])
            ->assertOk()
            ->assertJsonPath('credit.status', 'resolved');

        // Daily bus supply (Bedsheet = 400)
        $supplyResp = $this->postJson('/admin/daily-supplies', [
            'issue_date' => '2026-11-10',
            'bus_id' => $bus->id,
            'supply_item_code' => 'bedsheet_set',
        ])->assertCreated();
        $supplyId = $supplyResp->json('daily_supply.id');

        // Owner payment + Voucher lifecycle + PDF exclusion check
        $this->postJson('/admin/owner-payments', [
            'bus_id' => $bus->id,
            'payment_date' => '2026-11-12',
            'amount' => '500.00',
            'payment_mode' => 'bank_transfer',
        ])->assertCreated();

        $this->postJson('/admin/owner-vouchers/preview', [
            'bus_id' => $bus->id,
            'period_type' => 'custom',
            'period_start_date' => '2026-11-01',
            'period_end_date' => '2026-11-30',
        ])->assertOk()->assertJsonPath('preview.remaining_payable', '900.00');

        $voucherResp = $this->postJson('/admin/owner-vouchers', [
            'bus_id' => $bus->id,
            'period_type' => 'custom',
            'period_start_date' => '2026-11-01',
            'period_end_date' => '2026-11-30',
        ])->assertCreated();
        $voucherId = $voucherResp->json('owner_voucher.id');

        $this->postJson("/admin/owner-vouchers/{$voucherId}/finalize")
            ->assertOk()
            ->assertJsonPath('owner_voucher.workflow_status', OwnerVoucherStatus::Finalized->value);

        // Owner Voucher PDF DTO strictly excludes internal LDR & Agent commission totals and gross fare
        $pdfResp = $this->getJson("/admin/owner-vouchers/{$voucherId}/pdf")->assertOk();
        $pdfData = $pdfResp->json('voucher_pdf');
        $this->assertArrayNotHasKey('gross_fare_total', $pdfData);
        $this->assertArrayNotHasKey('ldr_commission_total', $pdfData);
        $this->assertArrayNotHasKey('agent_commission_total', $pdfData);
        $this->assertSame('1800.00', $pdfData['net_owner_payable']);

        // Reopen also remains supported for Admin supply-rate updates; direct cancel/delete works anytime & recalculates voucher
        $this->postJson("/admin/owner-vouchers/{$voucherId}/reopen", ['reopen_reason' => 'Fix booking'])
            ->assertOk()
            ->assertJsonPath('owner_voucher.workflow_status', OwnerVoucherStatus::Reopened->value);

        $this->deleteJson("/admin/bookings/{$bookingId}")->assertOk();
        $this->assertSame('0.00', OwnerVoucher::findOrFail($voucherId)->gross_fare_total);
        $this->assertDatabaseHas('booking_deletion_logs', [
            'booking_reference' => $bookingResp->json('booking.booking_reference'),
            'deleted_by' => $this->admin->id,
        ]);
        $this->getJson('/admin/bookings/deletion-logs')->assertOk();

        $this->deleteJson("/admin/daily-supplies/{$supplyId}")->assertOk();

        // Other Office Ledger, Payment & Settled toggle (does not alter monetary figures)
        $this->postJson('/admin/other-office-payments', [
            'other_office_id' => $otherOffice->id,
            'payment_date' => '2026-11-12',
            'amount' => '400.00',
            'payment_mode' => 'cash',
        ])->assertCreated();

        $this->patchJson("/admin/other-offices/{$otherOffice->id}/settled", ['is_settled' => true])
            ->assertOk()
            ->assertJsonPath('other_office.is_settled', true)
            ->assertJsonPath('ledger.remaining', '500.00');

        // Office Expense & Monthly Summary
        $rentCategory = OfficeExpenseCategory::where('slug', 'office_rent')->firstOrFail();
        $expResp = $this->postJson('/admin/office-expenses', [
            'expense_date' => '2026-11-05',
            'category_id' => $rentCategory->id,
            'description' => 'Office Monthly Rent',
            'amount' => '100.00',
            'payment_mode' => 'cash',
        ])->assertCreated();
        $expenseId = $expResp->json('office_expense.id');

        $this->patchJson("/admin/office-expenses/{$expenseId}", ['amount' => '120.00'])->assertOk();
        $this->getJson('/admin/office-expenses/monthly-summary?year=2026&month=11')
            ->assertOk()
            ->assertJsonPath('monthly_summary.total_expenses', '120.00');

        // Dashboard & All 7 Reports
        $this->getJson('/admin/dashboard')->assertOk()->assertJsonStructure(['summary' => ['net_office_income']]);
        $this->getJson('/admin/reports/bookings')->assertOk();
        $this->getJson('/admin/reports/collections')->assertOk();
        $this->getJson('/admin/reports/commissions')->assertOk();
        $this->getJson('/admin/reports/owner-settlements')->assertOk();
        $this->getJson('/admin/reports/other-office-settlements')->assertOk();
        $this->getJson('/admin/reports/supplies')->assertOk();
        $this->getJson('/admin/reports/expenses-net-income?year=2026&month=11')
            ->assertOk()
            ->assertJsonPath('office_expenses', '120.00');
    }

    public function test_controllers_delegate_to_existing_services_without_duplicating_business_logic(): void
    {
        $this->actingAs($this->admin);

        $owner = BusOwner::create(['name' => 'Spy Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-14-SP-0001', 'is_active' => true]);
        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();
        $route = TravelRoute::create([
            'route_name' => 'JODHPUR - JAIPUR',
            'origin_city' => 'JODHPUR',
            'destination_city' => 'JAIPUR',
            'is_active' => true,
        ]);

        $fakeBooking = new Booking(['id' => 1, 'bus_id' => $bus->id, 'route_id' => $route->id]);
        $fakeBooking->id = 1;

        $bookingServiceMock = Mockery::mock(BookingService::class);
        $bookingServiceMock->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data, User $actor) => $actor->id === $this->admin->id && (int) $data['bus_id'] === $bus->id)
            ->andReturn($fakeBooking);
        $this->app->instance(BookingService::class, $bookingServiceMock);

        $this->postJson('/admin/bookings', [
            'booking_type' => 'direct_office',
            'bus_id' => $bus->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => '2026-12-01',
            'customer_name' => 'Mock Passenger',
            'customer_mobile' => '9829000099',
            'number_of_seats' => 1,
            'seat_numbers' => ['S1'],
            'fare_per_seat' => '500.00',
        ])->assertCreated();

        $office = OtherOffice::create(['office_name' => 'Spy Office', 'is_active' => true, 'is_settled' => false]);
        $officeLedgerMock = Mockery::mock(OtherOfficeLedgerService::class);
        $officeLedgerMock->shouldReceive('toggleSettled')->once()->with($office->id, true)->andReturn($office);
        $officeLedgerMock->shouldReceive('getLedgerSummary')->once()->with($office->id)->andReturn(['remaining' => '0.00']);
        $this->app->instance(OtherOfficeLedgerService::class, $officeLedgerMock);

        $this->patchJson("/admin/other-offices/{$office->id}/settled", ['is_settled' => true])->assertOk();
    }
}
