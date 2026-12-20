<?php

namespace Tests\Feature;

use App\DTOs\OwnerVoucherPdfDto;
use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentEntryType;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\CustomerCreditStatus;
use App\Enums\OfficeExpenseCategorySlug;
use App\Enums\OwnerVoucherPeriod;
use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use App\Enums\SupplyItemCode;
use App\Enums\UpiProvider;
use App\Models\Booking;
use App\Models\BookingDeletionLog;
use App\Models\BookingPayment;
use App\Models\BookingSeat;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\City;
use App\Models\CustomerCredit;
use App\Models\OfficeExpenseCategory;
use App\Models\OtherOffice;
use App\Models\OwnerVoucher;
use App\Models\Route;
use App\Models\SupplyItem;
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
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoreBusinessServicesTest extends TestCase
{
    use RefreshDatabase;

    private function seedFoundationAndAdmin(): array
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::create([
            'name' => 'Admin Operator',
            'email' => 'admin.services@ldramawat.test',
            'password' => Hash::make('Secret123!'),
        ]);
        $admin->assignRole('Admin');

        $staff = User::create([
            'name' => 'Staff Operator',
            'email' => 'staff.services@ldramawat.test',
            'password' => Hash::make('Secret123!'),
        ]);
        $staff->assignRole('Booking Staff');

        $owner = BusOwner::create(['name' => 'Sharma Travels Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-PA-5555', 'is_active' => true]);
        $agent = TravelAgent::create(['name' => 'Royal Agent', 'is_active' => true]);
        $otherOffice = OtherOffice::create(['office_name' => 'Jain Travels Office', 'is_active' => true]);

        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();
        $ajmer = City::where('name', 'AJMER')->firstOrFail();

        return compact('admin', 'staff', 'owner', 'bus', 'agent', 'otherOffice', 'jodhpur', 'jaipur', 'ajmer');
    }

    public function test_booking_service_supports_all_three_types_commissions_independent_cities_and_seat_uniqueness(): void
    {
        $fx = $this->seedFoundationAndAdmin();
        $bookingService = app(BookingService::class);

        // 1. Direct Office Booking: 3 seats x 1000 = 3000 (10% LDR = 300, 90% Owner = 2700)
        $direct = $bookingService->create([
            'booking_type' => BookingType::DirectOffice,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['jaipur']->id,
            'travel_date' => '2026-12-25',
            'customer_name' => 'Ramesh',
            'customer_mobile' => '9876543210',
            'number_of_seats' => 3,
            'seat_numbers' => ['s1', 'S2', 's3'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        $this->assertSame('3000.00', $direct->total_fare);
        $this->assertSame('10.00', $direct->ldr_commission_rate);
        $this->assertSame('300.00', $direct->ldr_commission_amount);
        $this->assertSame('0.00', $direct->agent_commission_amount);
        $this->assertSame('2700.00', $direct->owner_payable_before_supplies);
        $this->assertSame('S1, S2, S3', $direct->seat_numbers_summary);
        $this->assertCount(3, $direct->seats);

        // Duplicate seat on same Bus + Travel Date + Route blocked
        $dupThrown = false;
        try {
            $bookingService->create([
                'booking_type' => BookingType::DirectOffice,
                'bus_id' => $fx['bus']->id,
                'from_city_id' => $fx['jodhpur']->id,
                'to_city_id' => $fx['jaipur']->id,
                'travel_date' => '2026-12-25',
                'customer_name' => 'Another Passenger',
                'customer_mobile' => '9999999999',
                'number_of_seats' => 1,
                'seat_numbers' => ['S2'],
                'fare_per_seat' => '1000.00',
            ], $fx['admin']);
        } catch (DomainException) {
            $dupThrown = true;
        }
        $this->assertTrue($dupThrown);

        // 2. Agent Booking on DIFFERENT route same bus/date (S2 allowed because Route differs!): 2 seats x 1000 = 2000 (5% LDR=100, 10% Agent=200, 85% Owner=1700)
        $agentBooking = $bookingService->create([
            'booking_type' => BookingType::Agent,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['ajmer']->id,
            'travel_date' => '2026-12-25',
            'travel_agent_id' => $fx['agent']->id,
            'customer_name' => 'Mahesh',
            'customer_mobile' => '9123456789',
            'number_of_seats' => 2,
            'seat_numbers' => ['S2', 'S4'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        $this->assertSame('2000.00', $agentBooking->total_fare);
        $this->assertSame('100.00', $agentBooking->ldr_commission_amount);
        $this->assertSame('200.00', $agentBooking->agent_commission_amount);
        $this->assertSame('1700.00', $agentBooking->owner_payable_before_supplies);

        // 3. Other Office Booking (no bus_id, manual route): 1 seat x 1000 = 1000 (10% LDR=100, 90% Other Office=900, Owner=0, owner_id=NULL)
        $otherBooking = $bookingService->create([
            'booking_type' => BookingType::OtherOffice,
            'origin_city' => 'Phalodi Border',
            'destination_city' => 'Gurgaon Gate',
            'travel_date' => '2026-12-25',
            'other_office_id' => $fx['otherOffice']->id,
            'customer_name' => 'Dinesh',
            'customer_mobile' => '9000011111',
            'number_of_seats' => 1,
            'seat_numbers' => ['S1'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        $this->assertNull($otherBooking->bus_id);
        $this->assertNull($otherBooking->bus_number_snapshot);
        $this->assertNull($otherBooking->owner_id);
        $this->assertNull($otherBooking->owner_name_snapshot);
        $this->assertSame('Phalodi Border – Gurgaon Gate', $otherBooking->route_name_snapshot);
        $this->assertSame('100.00', $otherBooking->ldr_commission_amount);
        $this->assertSame('900.00', $otherBooking->other_office_share_amount);
        $this->assertSame('0.00', $otherBooking->owner_payable_before_supplies);

        // Permanent deletion denied for non-Admin; allowed for Admin and records DEC-B05-log only
        $nonAdminBlocked = false;
        try {
            $bookingService->permanentDelete($otherBooking->id, $fx['staff']);
        } catch (DomainException) {
            $nonAdminBlocked = true;
        }
        $this->assertTrue($nonAdminBlocked);

        $log = $bookingService->permanentDelete($otherBooking->id, $fx['admin']);
        $this->assertSame($otherBooking->booking_reference, $log->booking_reference);
        $this->assertSame($fx['admin']->id, $log->deleted_by);
        $this->assertDatabaseMissing('bookings', ['id' => $otherBooking->id]);
        $this->assertDatabaseMissing('booking_seats', ['booking_id' => $otherBooking->id]);
    }

    public function test_payment_installments_channels_excess_credit_and_reversal_replacement_chains(): void
    {
        $fx = $this->seedFoundationAndAdmin();
        $bookingService = app(BookingService::class);
        $paymentService = app(BookingPaymentService::class);

        $booking = $bookingService->create([
            'booking_type' => BookingType::DirectOffice,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['jaipur']->id,
            'travel_date' => '2026-12-25',
            'customer_name' => 'Karan',
            'customer_mobile' => '9829012345',
            'number_of_seats' => 2,
            'seat_numbers' => ['A1', 'A2'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        // Installment 1: Office Cash 1000.00
        $p1 = $paymentService->recordPayment($booking->id, [
            'amount' => '1000.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'payment_date' => '2026-12-25',
        ], $fx['admin'])['payment'];

        // Pre-finalization direct edit permitted (1000 -> 1100)
        $p1 = $paymentService->updateDirect($p1->id, ['amount' => '1100.00'], $fx['admin']);
        $this->assertSame('1100.00', $p1->amount);

        // Revert back to 1000.00 for clean chain math
        $p1 = $paymentService->updateDirect($p1->id, ['amount' => '1000.00'], $fx['admin']);

        // Post-finalization reversal + replacement chain (1000 -> -1000 + 900 -> -900 + 950 = 950)
        $chain1 = $paymentService->reverseAndReplace($p1->id, [
            'new_amount' => '900.00',
            'payment_mode' => BookingPaymentMode::Upi,
            'upi_provider' => UpiProvider::Phonepe,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'correction_reason' => 'Wrong initial amount',
            'payment_date' => '2026-12-25',
        ], $fx['admin']);

        $this->assertSame('-1000.00', $chain1['reversal']->amount);
        $this->assertSame(BookingCollectionChannel::OfficeAgency, $chain1['reversal']->collection_channel);
        $this->assertSame($p1->payment_reference, $chain1['reversal']->original_payment_reference_snapshot);
        $this->assertSame($p1->id, $chain1['reversal']->root_payment_id);
        $this->assertSame($chain1['reversal']->id, $chain1['replacement']->replacement_for_reversal_id);

        // Second correction on the active replacement
        $chain2 = $paymentService->reverseAndReplace($chain1['replacement']->id, [
            'new_amount' => '950.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'correction_reason' => 'Final reconciliation',
            'payment_date' => '2026-12-25',
        ], $fx['admin']);
        $this->assertSame('-900.00', $chain2['reversal']->amount);
        $this->assertSame($p1->id, $chain2['replacement']->root_payment_id);

        // Installment 2: Direct Owner / Driver 500.00 (remaining = 2000 - 950 = 1050)
        $paymentService->recordPayment($booking->id, [
            'amount' => '500.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::DirectOwnerDriver,
            'payment_date' => '2026-12-25',
        ], $fx['admin']);

        $summary = $paymentService->getBookingPaymentSummary($booking->id);
        $this->assertSame('950.00', $summary['office_collection']);
        $this->assertSame('500.00', $summary['direct_owner_receipts']);
        $this->assertSame('1450.00', $summary['total_received']);
        $this->assertSame('550.00', $summary['remaining_outstanding']);

        // Excess payment: unconfirmed blocked; confirmed allocates 550 and records 250 credit
        $blockedExcess = false;
        try {
            $paymentService->recordPayment($booking->id, [
                'amount' => '800.00',
                'payment_mode' => BookingPaymentMode::Cash,
                'collection_channel' => BookingCollectionChannel::OfficeAgency,
                'payment_date' => '2026-12-25',
            ], $fx['admin'], false);
        } catch (DomainException) {
            $blockedExcess = true;
        }
        $this->assertTrue($blockedExcess);

        $excessRes = $paymentService->recordPayment($booking->id, [
            'amount' => '800.00',
            'payment_mode' => BookingPaymentMode::Upi,
            'upi_provider' => UpiProvider::Gpay,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'payment_date' => '2026-12-25',
        ], $fx['admin'], true);

        $this->assertSame('550.00', $excessRes['payment']->amount);
        $this->assertSame('250.00', $excessRes['credit']->credit_amount);
        $this->assertSame(CustomerCreditStatus::Unallocated, $excessRes['credit']->status);

        // Deleting the booking preserves CustomerCredit with source_booking_id = NULL
        $bookingService->permanentDelete($booking->id, $fx['admin']);
        $preservedCredit = CustomerCredit::findOrFail($excessRes['credit']->id);
        $this->assertNull($preservedCredit->source_booking_id);
        $this->assertSame($booking->booking_reference, $preservedCredit->source_booking_reference_snapshot);

        $resolved = $paymentService->resolveCustomerCredit($preservedCredit->id, $fx['admin'], 'Adjusted manually');
        $this->assertSame(CustomerCreditStatus::Resolved, $resolved->status);
    }

    public function test_daily_supplies_owner_ledger_voucher_snapshot_immutability_reopen_and_pdf_dto(): void
    {
        $fx = $this->seedFoundationAndAdmin();
        $bookingService = app(BookingService::class);
        $paymentService = app(BookingPaymentService::class);
        $supplyService = app(DailyBusSupplyService::class);
        $ownerLedger = app(OwnerLedgerService::class);
        $voucherService = app(OwnerVoucherService::class);

        // 2 bookings on SAME (bus, date, route) -> counts as 1 trip (DEC-V03)
        $b1 = $bookingService->create([
            'booking_type' => BookingType::DirectOffice,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['jaipur']->id,
            'travel_date' => '2026-12-20',
            'customer_name' => 'Pax 1',
            'customer_mobile' => '9811111111',
            'number_of_seats' => 2,
            'seat_numbers' => ['S1', 'S2'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']); // Gross 2000, LDR 200, Net Owner 1800

        $b2 = $bookingService->create([
            'booking_type' => BookingType::Agent,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['jaipur']->id,
            'travel_date' => '2026-12-20',
            'travel_agent_id' => $fx['agent']->id,
            'customer_name' => 'Pax 2',
            'customer_mobile' => '9822222222',
            'number_of_seats' => 1,
            'seat_numbers' => ['S3'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']); // Gross 1000, LDR 50, Agent 100, Net Owner 850

        // Other Office booking (bus_id NULL) MUST NOT enter Owner Ledger or Owner Voucher
        $bookingService->create([
            'booking_type' => BookingType::OtherOffice,
            'origin_city' => 'JODHPUR',
            'destination_city' => 'JAIPUR',
            'travel_date' => '2026-12-20',
            'other_office_id' => $fx['otherOffice']->id,
            'customer_name' => 'Pax Other',
            'customer_mobile' => '9833333333',
            'number_of_seats' => 1,
            'seat_numbers' => ['S4'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        // Direct Owner receipt of 500 on b1
        $paymentService->recordPayment($b1->id, [
            'amount' => '500.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::DirectOwnerDriver,
            'payment_date' => '2026-12-20',
        ], $fx['admin']);

        // Issue Bedsheet (₹400) + Water Bottle (₹150); duplicate rejected
        $issued = $supplyService->issueBatch($fx['bus']->id, '2026-12-20', [SupplyItemCode::BedsheetSet, SupplyItemCode::WaterBottleKit], $fx['admin']);
        $this->assertCount(2, $issued);
        $this->assertSame('400.00', $issued[0]->total_amount);
        $this->assertSame('150.00', $issued[1]->total_amount);

        $dupSupply = false;
        try {
            $supplyService->issue(['bus_id' => $fx['bus']->id, 'issue_date' => '2026-12-20', 'supply_item_code' => 'bedsheet_set'], $fx['admin']);
        } catch (DomainException) {
            $dupSupply = true;
        }
        $this->assertTrue($dupSupply);

        // Pre-voucher partial Owner payment of 600 (owner_voucher_id = NULL per DEC-S02)
        $prePay = $ownerLedger->recordPayment([
            'bus_id' => $fx['bus']->id,
            'payment_date' => '2026-12-21',
            'amount' => '600.00',
            'payment_mode' => BookingPaymentMode::BankTransfer,
        ], $fx['admin']);
        $this->assertNull($prePay->owner_voucher_id);

        // Live Owner Ledger: Gross 3000, Net 2650, Supplies 550, Final 2100, Direct 500, Paid 600 -> Remaining 1000
        $ledger = $ownerLedger->getOwnerSummary($fx['owner']->id);
        $this->assertSame('3000.00', $ledger['gross_fare']);
        $this->assertSame('2650.00', $ledger['net_owner_payable']);
        $this->assertSame('550.00', $ledger['actual_supplies_deductions']);
        $this->assertSame('2100.00', $ledger['final_owner_payable']);
        $this->assertSame('500.00', $ledger['direct_owner_receipts']);
        $this->assertSame('600.00', $ledger['earlier_owner_payments']);
        $this->assertSame('1000.00', $ledger['remaining_payable']);

        // Create & Finalize Last 7 Days voucher (2026-12-19 .. 2026-12-25)
        $voucher = $voucherService->createDraft([
            'bus_id' => $fx['bus']->id,
            'period_type' => OwnerVoucherPeriod::Last7Days,
            'anchor_date' => '2026-12-25',
        ], $fx['admin']);
        $voucher = $voucherService->finalize($voucher->id, $fx['admin']);

        $this->assertSame(OwnerVoucherStatus::Finalized, $voucher->workflow_status);
        $this->assertSame(1, $voucher->total_trips_count); // DEC-V03 distinct Bus+Date+Route
        $this->assertSame(3, $voucher->total_seats_count); // Excludes Other Office seat
        $this->assertSame('2100.00', $voucher->final_owner_payable);
        $this->assertSame('1000.00', $voucher->remaining_payable);
        $this->assertCount(1, $voucher->ownerPayments);

        // Exact duplicate voucher period blocked (DEC-V02)
        $dupVoucher = false;
        try {
            $voucherService->createDraft([
                'bus_id' => $fx['bus']->id,
                'period_type' => OwnerVoucherPeriod::Custom,
                'period_start_date' => '2026-12-19',
                'period_end_date' => '2026-12-25',
            ], $fx['admin']);
        } catch (DomainException) {
            $dupVoucher = true;
        }
        $this->assertTrue($dupVoucher);

        // Overlap preview warns cleanly without blocking (ADR-DB-12)
        $overlapPreview = $voucherService->preview($fx['bus']->id, OwnerVoucherPeriod::Custom, '2026-12-22', '2026-12-28');
        $this->assertFalse($overlapPreview['already_exists']);
        $this->assertCount(1, $overlapPreview['overlap_warnings']);

        // Confidential PDF DTO omits gross_fare_total, ldr_commission_total, agent_commission_total
        $pdfDto = $voucherService->toPdfDto($voucher);
        $this->assertInstanceOf(OwnerVoucherPdfDto::class, $pdfDto);
        $dtoProps = array_keys(get_object_vars($pdfDto));
        $this->assertNotContains('grossFareTotal', $dtoProps);
        $this->assertNotContains('ldrCommissionTotal', $dtoProps);
        $this->assertNotContains('agentCommissionTotal', $dtoProps);
        $this->assertSame('2650.00', $pdfDto->netOwnerPayable);

        // DEC-SP04 Option A: Admin edits Bedsheet ₹400 -> ₹300 AFTER finalization
        $editResult = $supplyService->update($issued[0]->id, ['applied_rate' => '300.00'], $fx['admin']);
        $this->assertCount(1, $editResult['affected_finalized_vouchers']);

        // Live Owner Ledger updates immediately (Supplies 450, Remaining 1100); Finalized Voucher stays frozen at 400 / 1000!
        $liveAfterSupply = $ownerLedger->getOwnerSummary($fx['owner']->id);
        $this->assertSame('450.00', $liveAfterSupply['actual_supplies_deductions']);
        $this->assertSame('1100.00', $liveAfterSupply['remaining_payable']);
        $frozenVoucher = OwnerVoucher::findOrFail($voucher->id);
        $this->assertSame('400.00', $frozenVoucher->bedsheet_deduction_total);
        $this->assertSame('1000.00', $frozenVoucher->remaining_payable);

        // Direct cancellation/deletion works even while voucher is Finalized, removes booking/seats/payments & recalculates voucher automatically
        $bookingService->permanentDelete($b1->id, $fx['admin']);
        $afterCancel = OwnerVoucher::findOrFail($voucher->id);
        $this->assertSame(OwnerVoucherStatus::Finalized, $afterCancel->workflow_status);
        $this->assertSame('1000.00', $afterCancel->gross_fare_total);
        $this->assertSame('850.00', $afterCancel->net_owner_payable);
        $this->assertSame('400.00', $afterCancel->bedsheet_deduction_total);
        $this->assertSame('0.00', $afterCancel->direct_owner_receipts_total);
        $this->assertDatabaseMissing('bookings', ['id' => $b1->id]);
        $this->assertDatabaseMissing('owner_voucher_bookings', ['booking_id' => $b1->id]);

        // Admin reopens and re-finalizes: picks up ₹300 bedsheet & preserves single ₹600 payment without duplication
        $reopened = $voucherService->reopen($voucher->id, $fx['admin'], 'Apply edited supply rate');
        $this->assertSame(OwnerVoucherStatus::Reopened, $reopened->workflow_status);
        $refinalized = $voucherService->finalize($reopened->id, $fx['admin']);

        $this->assertSame('300.00', $refinalized->bedsheet_deduction_total);
        $this->assertSame('400.00', $refinalized->final_owner_payable); // 850 - 300 - 150
        $this->assertSame('600.00', $refinalized->earlier_owner_payments_total);
        $this->assertSame('0.00', $refinalized->remaining_payable);
        $this->assertCount(1, $refinalized->ownerPayments);
    }

    public function test_other_office_ledger_credit_expenses_and_dashboard_analytics_isolation(): void
    {
        $fx = $this->seedFoundationAndAdmin();
        $bookingService = app(BookingService::class);
        $paymentService = app(BookingPaymentService::class);
        $otherOfficeService = app(OtherOfficeLedgerService::class);
        $expenseService = app(OfficeExpenseService::class);
        $dashboard = app(DashboardAnalyticsService::class);

        // Direct (1000 -> LDR 100), Agent (2000 -> LDR 100, Agent 200), Other Office (3000 -> LDR 300, Other Office 2700)
        $bDirect = $bookingService->create([
            'booking_type' => BookingType::DirectOffice,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['jaipur']->id,
            'travel_date' => '2026-12-15',
            'customer_name' => 'C1',
            'customer_mobile' => '9000000001',
            'number_of_seats' => 1,
            'seat_numbers' => ['S1'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        $bAgent = $bookingService->create([
            'booking_type' => BookingType::Agent,
            'bus_id' => $fx['bus']->id,
            'from_city_id' => $fx['jodhpur']->id,
            'to_city_id' => $fx['ajmer']->id,
            'travel_date' => '2026-12-15',
            'travel_agent_id' => $fx['agent']->id,
            'customer_name' => 'C2',
            'customer_mobile' => '9000000002',
            'number_of_seats' => 2,
            'seat_numbers' => ['S1', 'S2'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        $bOther = $bookingService->create([
            'booking_type' => BookingType::OtherOffice,
            'origin_city' => 'JAIPUR',
            'destination_city' => 'JODHPUR',
            'travel_date' => '2026-12-15',
            'other_office_id' => $fx['otherOffice']->id,
            'customer_name' => 'C3',
            'customer_mobile' => '9000000003',
            'number_of_seats' => 3,
            'seat_numbers' => ['S1', 'S2', 'S3'],
            'fare_per_seat' => '1000.00',
        ], $fx['admin']);

        // Other Office paid 2000 out of 2700 -> Remaining 700
        $otherOfficeService->recordPayment($fx['otherOffice']->id, [
            'amount' => '2000.00',
            'payment_date' => '2026-12-16',
            'payment_mode' => BookingPaymentMode::BankTransfer,
        ], $fx['admin']);

        // Toggling manual is_settled must NOT affect monetary numbers
        $otherOfficeService->toggleSettled($fx['otherOffice']->id, true);
        $ooBeforeDelete = $otherOfficeService->getLedgerSummary($fx['otherOffice']->id);
        $this->assertTrue($ooBeforeDelete['is_settled']);
        $this->assertSame('2700.00', $ooBeforeDelete['payable']);
        $this->assertSame('2000.00', $ooBeforeDelete['paid']);
        $this->assertSame('700.00', $ooBeforeDelete['remaining']);
        $this->assertSame('0.00', $ooBeforeDelete['credit']);

        // Customer payments: Office Cash 1000 + reversal/replacement (2000 -> -2000 + 1800) + Direct Owner 500
        $paymentService->recordPayment($bDirect->id, [
            'amount' => '1000.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'payment_date' => '2026-12-15',
        ], $fx['admin']);
        $pAgent = $paymentService->recordPayment($bAgent->id, [
            'amount' => '1500.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'payment_date' => '2026-12-15',
        ], $fx['admin'])['payment'];
        $paymentService->reverseAndReplace($pAgent->id, [
            'new_amount' => '1400.00',
            'payment_mode' => BookingPaymentMode::Upi,
            'upi_provider' => UpiProvider::Paytm,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'correction_reason' => 'Short cash',
            'payment_date' => '2026-12-15',
        ], $fx['admin']);
        $paymentService->recordPayment($bAgent->id, [
            'amount' => '500.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::DirectOwnerDriver,
            'payment_date' => '2026-12-15',
        ], $fx['admin']);

        // Monthly expense: 250.00 in Dec 2026
        $teaCat = OfficeExpenseCategory::where('slug', OfficeExpenseCategorySlug::TeaPantry->value)->firstOrFail();
        $expenseService->create([
            'expense_date' => '2026-12-15',
            'category_id' => $teaCat->id,
            'description' => 'Office Tea',
            'amount' => '250.00',
            'payment_mode' => BookingPaymentMode::Cash,
        ], $fx['admin']);

        $expSummary = $expenseService->getMonthlySummary(2026, 12);
        $this->assertSame('250.00', $expSummary['total_expenses']);

        // Dashboard metrics check:
        // Gross = 6000, LDR = 100+100+300 = 500, Expenses = 250 -> Net Office Income = 250.00
        // Office Collection = 1000 + (1500 - 1500 + 1400) = 2400.00; Direct Owner = 500.00
        // Pending Other Office Payable = 700.00 (ignores is_settled = true!)
        $kpi = $dashboard->getSummary('2026-12-01', '2026-12-31');
        $this->assertSame(3, $kpi['total_bookings']);
        $this->assertSame(6, $kpi['total_seats_sold']);
        $this->assertSame('6000.00', $kpi['gross_ticket_sales']);
        $this->assertSame('500.00', $kpi['ldr_commission_income']);
        $this->assertSame('200.00', $kpi['agent_commission_total']);
        $this->assertSame('2700.00', $kpi['other_office_share_total']);
        $this->assertSame('2400.00', $kpi['office_collection']);
        $this->assertSame('500.00', $kpi['direct_owner_receipts']);
        $this->assertSame('250.00', $kpi['office_expenses']);
        $this->assertSame('250.00', $kpi['net_office_income']);
        $this->assertSame('700.00', $kpi['pending_other_office_payable']);

        // Delete paid Other Office booking -> payment retained, credit becomes 2000.00 (DEC-O01)
        $bookingService->permanentDelete($bOther->id, $fx['admin']);
        $ooAfterDelete = $otherOfficeService->getLedgerSummary($fx['otherOffice']->id);
        $this->assertSame('0.00', $ooAfterDelete['payable']);
        $this->assertSame('2000.00', $ooAfterDelete['paid']);
        $this->assertSame('0.00', $ooAfterDelete['remaining']);
        $this->assertSame('2000.00', $ooAfterDelete['credit']);
    }
}
