<?php

namespace Tests\Feature;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\OwnerVoucherPeriod;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\City;
use App\Models\Route;
use App\Models\User;
use App\Services\BookingPaymentService;
use App\Services\BookingService;
use App\Services\DashboardAnalyticsService;
use App\Services\OwnerLedgerService;
use App\Services\OwnerVoucherService;
use Database\Seeders\OfficeExpenseCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SupplyItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OnlinePlatformBookingAndVoucherTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private BusOwner $defaultOwner;

    private BusOwner $customOwner;

    private Bus $defaultBus;

    private Bus $customBus;

    private City $jaipur;

    private City $jodhpur;

    private City $phalodi;

    private City $chirai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            SupplyItemSeeder::class,
            OfficeExpenseCategorySeeder::class,
        ]);

        $this->admin = User::factory()->create([
            'email' => 'online-admin@ldrtravels.local',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('Admin');

        $this->defaultOwner = BusOwner::create([
            'name' => 'Default Rate Owner',
            'phone' => '9800000001',
            'is_active' => true,
        ]);

        $this->customOwner = BusOwner::create([
            'name' => 'Discount Rate Owner',
            'phone' => '9800000002',
            'is_active' => true,
        ]);

        $this->defaultBus = Bus::create([
            'owner_id' => $this->defaultOwner->id,
            'bus_number' => 'RJ-19-PA-0033',
            'is_active' => true,
        ]);

        $this->customBus = Bus::create([
            'owner_id' => $this->defaultOwner->id,
            'bus_number' => 'RJ-19-PA-0077',
            'online_office_commission_rate' => '7.00',
            'is_active' => true,
        ]);

        $this->jaipur = City::create(['name' => 'JAIPUR', 'is_active' => true]);
        $this->jodhpur = City::create(['name' => 'JODHPUR', 'is_active' => true]);
        $this->phalodi = City::create(['name' => 'PHALODI', 'is_active' => true]);
        $this->chirai = City::create(['name' => 'CHIRAI', 'is_active' => true]);
    }

    public function test_online_platform_default_and_owner_custom_rates_with_bank_auto_collection(): void
    {
        $bookingService = app(BookingService::class);
        $paymentService = app(BookingPaymentService::class);
        $analytics = app(DashboardAnalyticsService::class);

        // 1. Default owner (null => 10% office + 15% platform = 25% total => 75% owner) on ₹700 RedBus ticket
        $redbus = $bookingService->create([
            'booking_type' => BookingType::OnlinePlatform->value,
            'online_platform_name' => 'RedBus',
            'online_booking_reference' => 'RB-TEST-101',
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->jaipur->id,
            'to_city_id' => $this->jodhpur->id,
            'travel_date' => '2026-12-18',
            'customer_name' => 'Asha Verma',
            'customer_mobile' => '9876500001',
            'number_of_seats' => 1,
            'fare_per_seat' => '700.00',
            'payment_date' => '2026-12-18',
        ], $this->admin);

        $this->assertSame(BookingType::OnlinePlatform, $redbus->booking_type);
        $this->assertSame('RedBus', $redbus->online_platform_name);
        $this->assertSame('15.00', (string) $redbus->platform_commission_rate);
        $this->assertSame('105.00', (string) $redbus->platform_commission_amount);
        $this->assertSame('10.00', (string) $redbus->ldr_commission_rate);
        $this->assertSame('70.00', (string) $redbus->ldr_commission_amount);
        $this->assertSame('0.00', (string) $redbus->agent_commission_amount);
        $this->assertSame('525.00', (string) $redbus->owner_payable_before_supplies);

        // Auto-recorded into Office Bank Collection with ₹0 customer outstanding
        $this->assertCount(1, $redbus->payments);
        $autoPayment = $redbus->payments->first();
        $this->assertSame(BookingPaymentMode::BankTransfer, $autoPayment->payment_mode);
        $this->assertSame(BookingCollectionChannel::OfficeAgency, $autoPayment->collection_channel);
        $this->assertSame('700.00', (string) $autoPayment->amount);
        $this->assertSame('RB-TEST-101', $autoPayment->transaction_reference);
        $this->assertSame('0.00', $paymentService->getBookingPaymentSummary($redbus->id)['remaining_outstanding']);

        // 2. Negotiated owner (7% office + 15% platform = 22% total => 78% owner) on ₹700 AbhiBus ticket
        $abhibus = $bookingService->create([
            'booking_type' => BookingType::OnlinePlatform->value,
            'online_platform_name' => 'AbhiBus',
            'bus_id' => $this->customBus->id,
            'from_city_id' => $this->phalodi->id,
            'to_city_id' => $this->chirai->id,
            'travel_date' => '2026-12-18',
            'customer_name' => 'Vikram Rathore',
            'customer_mobile' => '9876500002',
            'number_of_seats' => 1,
            'fare_per_seat' => '700.00',
            'payment_date' => '2026-12-18',
        ], $this->admin);

        $this->assertSame('15.00', (string) $abhibus->platform_commission_rate);
        $this->assertSame('105.00', (string) $abhibus->platform_commission_amount);
        $this->assertSame('7.00', (string) $abhibus->ldr_commission_rate);
        $this->assertSame('49.00', (string) $abhibus->ldr_commission_amount);
        $this->assertSame('546.00', (string) $abhibus->owner_payable_before_supplies);

        // Changing Bus Master rate later must NOT change historical snapshot
        $this->customBus->update(['online_office_commission_rate' => '8.00']);
        $abhibus->refresh();
        $this->assertSame('7.00', (string) $abhibus->ldr_commission_rate);
        $this->assertSame('49.00', (string) $abhibus->ldr_commission_amount);

        // 3. Add one Offline booking (₹1,000 Direct Office => ₹100 LDR, ₹900 Owner)
        $bookingService->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->jaipur->id,
            'to_city_id' => $this->jodhpur->id,
            'travel_date' => '2026-12-18',
            'customer_name' => 'Sohan Lal',
            'customer_mobile' => '9876500003',
            'number_of_seats' => 2,
            'fare_per_seat' => '500.00',
            'payment_option' => 'cash',
            'payment_date' => '2026-12-18',
        ], $this->admin);

        // 4. Dashboard KPI combines LDR income (100 offline + 70 + 49 online = 219) and separates Platform 210
        $summary = $analytics->getSummary('2026-12-18', '2026-12-18');
        $this->assertSame('219.00', $summary['ldr_commission_income']);
        $this->assertSame('100.00', $summary['offline_ldr_commission']);
        $this->assertSame('119.00', $summary['online_ldr_commission']);
        $this->assertSame('210.00', $summary['online_platform_commission_total']);
        $this->assertSame('1400.00', $summary['online_bank_collection'] ?? $summary['office_bank_collection']);
        $this->assertSame('1400.00', $summary['office_bank_collection']);
        $this->assertSame('1000.00', $summary['office_cash']);
        $this->assertSame('2400.00', $summary['office_collection']);
    }

    public function test_multipage_owner_voucher_splits_offline_online_and_groups_routes(): void
    {
        $bookingService = app(BookingService::class);
        $voucherService = app(OwnerVoucherService::class);
        $ledgerService = app(OwnerLedgerService::class);

        // Route 1: JAIPUR – JODHPUR (2 Offline seats @ ₹500 = ₹900 owner + 2 Online seats @ ₹700 = ₹1050 owner => 4 seats, ₹1950)
        $bookingService->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->jaipur->id,
            'to_city_id' => $this->jodhpur->id,
            'travel_date' => '2026-12-15',
            'customer_name' => 'Offline Guest 1',
            'customer_mobile' => '9111111111',
            'number_of_seats' => 2,
            'fare_per_seat' => '500.00',
            'payment_option' => 'cash',
            'payment_date' => '2026-12-15',
        ], $this->admin);

        $onlineBooking = $bookingService->create([
            'booking_type' => BookingType::OnlinePlatform->value,
            'online_platform_name' => 'RedBus',
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->jaipur->id,
            'to_city_id' => $this->jodhpur->id,
            'travel_date' => '2026-12-16',
            'customer_name' => 'Online Guest 1',
            'customer_mobile' => '9222222222',
            'number_of_seats' => 2,
            'fare_per_seat' => '700.00',
            'payment_date' => '2026-12-16',
        ], $this->admin);

        // Route 2: PHALODI – CHIRAI (2 Offline seats @ ₹400 = ₹720 owner)
        $bookingService->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->phalodi->id,
            'to_city_id' => $this->chirai->id,
            'travel_date' => '2026-12-17',
            'customer_name' => 'Offline Guest 2',
            'customer_mobile' => '9333333333',
            'number_of_seats' => 2,
            'fare_per_seat' => '400.00',
            'payment_option' => 'cash',
            'payment_date' => '2026-12-17',
        ], $this->admin);

        // Owner Ledger includes Offline + Online
        $ownerSummary = $ledgerService->getOwnerSummary($this->defaultOwner->id, '2026-12-14', '2026-12-20', $this->defaultBus->id);
        $this->assertSame('1620.00', $ownerSummary['offline_net_owner_payable']);
        $this->assertSame('1050.00', $ownerSummary['online_net_owner_payable']);
        $this->assertSame('2670.00', $ownerSummary['net_owner_payable']);
        $this->assertSame('210.00', $ownerSummary['platform_commission']);

        $voucher = $voucherService->createDraft([
            'bus_id' => $this->defaultBus->id,
            'period_type' => OwnerVoucherPeriod::Custom->value,
            'period_start_date' => '2026-12-14',
            'period_end_date' => '2026-12-20',
            'issue_date' => '2026-12-20',
        ], $this->admin);

        $voucher = $voucherService->finalize($voucher->id, $this->admin);

        $this->assertSame(4, $voucher->offline_seats_count);
        $this->assertSame(2, $voucher->online_seats_count);
        $this->assertSame('1620.00', (string) $voucher->offline_owner_payable_total);
        $this->assertSame('1050.00', (string) $voucher->online_owner_payable_total);
        $this->assertSame('2670.00', (string) $voucher->net_owner_payable);
        $this->assertSame('210.00', (string) $voucher->platform_commission_total);

        // Confidential JSON PDF DTO omits internal commissions and provides grouped route breakdown
        $jsonResponse = $this->actingAs($this->admin)
            ->getJson(route('admin.owner-vouchers.pdf', $voucher))
            ->assertOk()
            ->assertJsonMissingPath('voucher_pdf.gross_fare_total')
            ->assertJsonMissingPath('voucher_pdf.ldr_commission_total')
            ->assertJsonMissingPath('voucher_pdf.agent_commission_total')
            ->assertJsonMissingPath('voucher_pdf.platform_commission_total')
            ->assertJsonPath('voucher_pdf.offline_owner_payable_total', '1620.00')
            ->assertJsonPath('voucher_pdf.online_owner_payable_total', '1050.00')
            ->assertJsonPath('voucher_pdf.net_owner_payable', '2670.00');

        $routes = $jsonResponse->json('voucher_pdf.route_breakdown');
        $this->assertCount(2, $routes);
        $this->assertSame('JAIPUR – JODHPUR', $routes[0]['route_name']);
        $this->assertSame(2, $routes[0]['offline_seats']);
        $this->assertSame(2, $routes[0]['online_seats']);
        $this->assertSame(4, $routes[0]['total_seats']);
        $this->assertSame('1950.00', $routes[0]['total_payable']);
        $this->assertSame('PHALODI – CHIRAI', $routes[1]['route_name']);
        $this->assertSame(2, $routes[1]['total_seats']);
        $this->assertSame('720.00', $routes[1]['total_payable']);

        $dailyEntries = $jsonResponse->json('voucher_pdf.daily_route_entries');
        $this->assertCount(3, $dailyEntries);
        $this->assertSame('offline', $dailyEntries[0]['channel']);
        $this->assertSame('sleeper', $dailyEntries[0]['seat_type']);
        $this->assertSame('online', $dailyEntries[1]['channel']);
        $this->assertSame('sleeper', $dailyEntries[1]['seat_type']);
        $this->assertSame('PHALODI – CHIRAI', $dailyEntries[2]['route_name']);

        // Binary PDF download succeeds and produces 2 pages (Page 1 summary + Page 2 route breakdown)
        $pdfRes = $this->actingAs($this->admin)->get(route('admin.owner-vouchers.pdf', $voucher));
        $pdfRes->assertOk();
        $pdfBytes = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $pageCount = preg_match_all('/\/Type\s*\/Page\b(?!s)/', $pdfBytes);
        $this->assertSame(2, $pageCount);

        // UI pages render cleanly
        $this->actingAs($this->admin)->get(route('admin.bookings.create'))
            ->assertOk()
            ->assertSee('Online Booking (RedBus / AbhiBus)')
            ->assertSee('Offline Booking');
        $this->actingAs($this->admin)->get(route('admin.buses.index'))
            ->assertOk()
            ->assertSee('Online Office %')
            ->assertSee('7.00%')
            ->assertSee('10.00% (Def)');
        $this->actingAs($this->admin)->get(route('admin.bus-owners.index'))
            ->assertOk()
            ->assertDontSee('Online Office %');
        $this->actingAs($this->admin)->get(route('admin.owner-vouchers.show', $voucher))
            ->assertOk()
            ->assertSee('Route-Wise Summary (PDF Page 2+)')
            ->assertSee('Platform Commission Total');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Online Platform Comm.')
            ->assertSee('Bank Collection');

        // Permanent deletion of online booking refreshes voucher split totals cleanly
        $bookingService->permanentDelete($onlineBooking->id, $this->admin);
        $voucher->refresh();
        $this->assertSame('1620.00', (string) $voucher->offline_owner_payable_total);
        $this->assertSame('0.00', (string) $voucher->online_owner_payable_total);
        $this->assertSame('1620.00', (string) $voucher->net_owner_payable);
        $this->assertSame(0, $voucher->online_seats_count);
    }

    public function test_online_platform_booking_can_be_submitted_via_http_form(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.store'), [
            'booking_type' => 'online_platform',
            'online_platform_name' => 'AbhiBus',
            'online_booking_reference' => 'AB-9988',
            'bus_id' => $this->customBus->id,
            'from_city_id' => $this->jaipur->id,
            'to_city_id' => $this->jodhpur->id,
            'travel_date' => '2026-12-20',
            'customer_name' => 'HTTP Online Passenger',
            'customer_mobile' => '9444444444',
            'seat_type' => 'sleeper',
            'number_of_seats' => 1,
            'fare_per_seat' => '1000.00',
            'payment_date' => '2026-12-20',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'booking_type' => 'online_platform',
            'online_platform_name' => 'AbhiBus',
            'platform_commission_amount' => '150.00',
            'ldr_commission_rate' => '7.00',
            'ldr_commission_amount' => '70.00',
            'owner_payable_before_supplies' => '780.00',
        ]);
        $this->assertDatabaseHas('booking_payments', [
            'payment_mode' => 'bank_transfer',
            'collection_channel' => 'office_agency',
            'amount' => '1000.00',
            'transaction_reference' => 'AB-9988',
        ]);
    }

    public function test_only_finalized_voucher_can_be_deleted_with_admin_password_preserving_all_data(): void
    {
        $bookingService = app(BookingService::class);
        $voucherService = app(OwnerVoucherService::class);
        $ledgerService = app(OwnerLedgerService::class);

        $this->admin->update(['password' => 'SecretPass@123']);

        // Week 1 booking + advance payout
        $week1Booking = $bookingService->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->jaipur->id,
            'to_city_id' => $this->jodhpur->id,
            'travel_date' => '2026-12-15',
            'customer_name' => 'Week 1 Passenger',
            'customer_mobile' => '9555555551',
            'number_of_seats' => 2,
            'fare_per_seat' => '500.00',
            'payment_option' => 'cash',
            'payment_date' => '2026-12-15',
        ], $this->admin);

        $advance = $ledgerService->recordPayment([
            'bus_id' => $this->defaultBus->id,
            'payment_date' => '2026-12-17',
            'amount' => '300.00',
            'payment_mode' => 'cash',
            'collected_by_name' => 'Ramesh Driver',
        ], $this->admin);

        // Week 2 booking
        $week2Booking = $bookingService->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $this->defaultBus->id,
            'from_city_id' => $this->phalodi->id,
            'to_city_id' => $this->chirai->id,
            'travel_date' => '2026-12-22',
            'customer_name' => 'Week 2 Passenger',
            'customer_mobile' => '9555555552',
            'number_of_seats' => 1,
            'fare_per_seat' => '600.00',
            'payment_option' => 'cash',
            'payment_date' => '2026-12-22',
        ], $this->admin);

        $draft = $voucherService->createDraft([
            'bus_id' => $this->defaultBus->id,
            'period_type' => OwnerVoucherPeriod::Custom->value,
            'period_start_date' => '2026-12-14',
            'period_end_date' => '2026-12-20',
            'issue_date' => '2026-12-20',
        ], $this->admin);

        // 1. Draft voucher cannot be deleted even with correct password
        $this->actingAs($this->admin)
            ->deleteJson(route('admin.owner-vouchers.destroy', $draft), ['password' => 'SecretPass@123'])
            ->assertStatus(422);
        $this->assertDatabaseHas('owner_vouchers', ['id' => $draft->id]);

        // 2. Finalize Week 1 (links the ₹300 advance)
        $finalized = $voucherService->finalize($draft->id, $this->admin);
        $this->assertSame($finalized->id, $advance->fresh()->owner_voucher_id);

        // Finalized show page displays Delete Voucher button
        $this->actingAs($this->admin)
            ->get(route('admin.owner-vouchers.show', $finalized))
            ->assertOk()
            ->assertSee('Delete Voucher');

        // 3. Wrong password fails and preserves finalized voucher
        $this->actingAs($this->admin)
            ->deleteJson(route('admin.owner-vouchers.destroy', $finalized), ['password' => 'WrongPassword'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
        $this->assertDatabaseHas('owner_vouchers', ['id' => $finalized->id]);

        // 4. Correct password deletes ONLY the finalized voucher; preserves bookings, payments & unlinks advance
        $this->actingAs($this->admin)
            ->deleteJson(route('admin.owner-vouchers.destroy', $finalized), ['password' => 'SecretPass@123'])
            ->assertOk()
            ->assertJsonPath('deleted_voucher.unlinked_payments_count', 1);

        $this->assertDatabaseMissing('owner_vouchers', ['id' => $finalized->id]);
        $this->assertDatabaseMissing('owner_voucher_bookings', ['owner_voucher_id' => $finalized->id]);
        $this->assertDatabaseHas('bookings', ['id' => $week1Booking->id]);
        $this->assertDatabaseHas('bookings', ['id' => $week2Booking->id]);
        $this->assertDatabaseHas('owner_payments', ['id' => $advance->id, 'owner_voucher_id' => null]);

        // 5. Week 1 voucher can be recreated cleanly and auto-relinks the ₹300 advance
        $recreated = $voucherService->createDraft([
            'bus_id' => $this->defaultBus->id,
            'period_type' => OwnerVoucherPeriod::Custom->value,
            'period_start_date' => '2026-12-14',
            'period_end_date' => '2026-12-20',
            'issue_date' => '2026-12-20',
        ], $this->admin);
        $recreated = $voucherService->finalize($recreated->id, $this->admin);
        $this->assertSame($recreated->id, $advance->fresh()->owner_voucher_id);
        $this->assertSame('900.00', (string) $recreated->net_owner_payable);
        $this->assertSame('600.00', (string) $recreated->remaining_payable);

        // 6. Week 2 voucher strictly includes ONLY Week 2 booking (₹540 owner payable) and NOT Week 1 booking/advance
        $week2Voucher = $voucherService->createDraft([
            'bus_id' => $this->defaultBus->id,
            'period_type' => OwnerVoucherPeriod::Custom->value,
            'period_start_date' => '2026-12-21',
            'period_end_date' => '2026-12-27',
            'issue_date' => '2026-12-27',
        ], $this->admin);
        $this->assertSame('540.00', (string) $week2Voucher->net_owner_payable);
        $this->assertSame('0.00', (string) $week2Voucher->earlier_owner_payments_total);
        $this->assertSame('540.00', (string) $week2Voucher->remaining_payable);
    }
}
