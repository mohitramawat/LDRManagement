<?php

namespace Tests\Feature;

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
use App\Models\DailyBusSupply;
use App\Models\OfficeExpense;
use App\Models\OfficeExpenseCategory;
use App\Models\OtherOffice;
use App\Models\OtherOfficePayment;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Models\OwnerVoucherBooking;
use App\Models\Route;
use App\Models\SupplyItem;
use App\Models\TravelAgent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EloquentDomainRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_origin_and_destination_city_relationships_and_casts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $origin = City::where('name', 'JODHPUR')->firstOrFail();
        $destination = City::where('name', 'JAIPUR')->firstOrFail();

        $route = Route::create([
            'route_name' => 'JODHPUR – JAIPUR',
            'origin_city' => $origin->name,
            'destination_city' => $destination->name,
            'is_active' => true,
        ]);

        $this->assertTrue($route->is_active);
        $this->assertSame('JODHPUR', $route->originCity->name);
        $this->assertSame('JAIPUR', $route->destinationCity->name);
        $this->assertTrue($origin->originRoutes->contains($route));
        $this->assertTrue($destination->destinationRoutes->contains($route));
    }

    public function test_booking_payment_chains_vouchers_supplies_expenses_and_other_office_relations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::create([
            'name' => 'Admin Operator',
            'email' => 'admin.eloquent@ldramawat.test',
            'password' => Hash::make('Secret123!'),
        ]);

        $owner = BusOwner::create(['name' => 'Ramawat Owner', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-PA-1111', 'is_active' => true]);
        $route = Route::create([
            'route_name' => 'JODHPUR – JAIPUR',
            'origin_city' => 'JODHPUR',
            'destination_city' => 'JAIPUR',
            'is_active' => true,
        ]);
        $agent = TravelAgent::create(['name' => 'Rajasthan Travels Agent', 'is_active' => true]);
        $otherOffice = OtherOffice::create([
            'office_name' => 'Jodhpur Jain Partner',
            'is_settled' => false,
            'is_active' => true,
        ]);

        $this->assertTrue($bus->owner->is($owner));
        $this->assertTrue($owner->buses->contains($bus));
        $this->assertFalse($otherOffice->is_settled);

        // Agent booking with seats, payment correction chain, credit, and voucher
        $agentBooking = Booking::create([
            'booking_reference' => 'BK-EL-0001',
            'booking_type' => BookingType::Agent,
            'travel_date' => '2026-12-25',
            'bus_id' => $bus->id,
            'route_id' => $route->id,
            'owner_id' => $owner->id,
            'travel_agent_id' => $agent->id,
            'customer_name' => 'Suresh',
            'customer_mobile' => '9876543210',
            'number_of_seats' => 2,
            'seat_numbers_summary' => 'S1, S2',
            'fare_per_seat' => '500.00',
            'total_fare' => '1000.00',
            'bus_number_snapshot' => 'RJ-19-PA-1111',
            'owner_name_snapshot' => 'Ramawat Owner',
            'route_name_snapshot' => 'JODHPUR – JAIPUR',
            'agent_name_snapshot' => 'Rajasthan Travels Agent',
            'ldr_commission_rate' => '5.00',
            'ldr_commission_amount' => '50.00',
            'agent_commission_rate' => '10.00',
            'agent_commission_amount' => '100.00',
            'other_office_share_rate' => '0.00',
            'other_office_share_amount' => '0.00',
            'owner_payable_before_supplies' => '850.00',
            'created_by' => $admin->id,
        ]);

        $this->assertSame(BookingType::Agent, $agentBooking->booking_type);
        $this->assertInstanceOf(Carbon::class, $agentBooking->travel_date);
        $this->assertSame('1000.00', $agentBooking->total_fare);
        $this->assertSame('850.00', $agentBooking->owner_payable_before_supplies);
        $this->assertTrue($agentBooking->bus->is($bus));
        $this->assertTrue($agentBooking->route->is($route));
        $this->assertTrue($agentBooking->owner->is($owner));
        $this->assertTrue($agentBooking->travelAgent->is($agent));

        $seat1 = BookingSeat::create([
            'booking_id' => $agentBooking->id,
            'bus_id' => $bus->id,
            'travel_date' => '2026-12-25',
            'route_id' => $route->id,
            'seat_number' => 'S1',
        ]);
        $this->assertTrue($seat1->booking->is($agentBooking));
        $this->assertTrue($agentBooking->seats->contains($seat1));

        // Payment + Reversal + Replacement chain
        $origPayment = BookingPayment::create([
            'payment_reference' => 'PAY-EL-0001',
            'booking_id' => $agentBooking->id,
            'entry_type' => BookingPaymentEntryType::Payment,
            'payment_date' => '2026-12-25',
            'amount' => '1000.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'recorded_by' => $admin->id,
        ]);
        $reversal = BookingPayment::create([
            'payment_reference' => 'PAY-EL-0002',
            'booking_id' => $agentBooking->id,
            'entry_type' => BookingPaymentEntryType::Reversal,
            'reversed_payment_id' => $origPayment->id,
            'root_payment_id' => $origPayment->id,
            'original_payment_reference_snapshot' => 'PAY-EL-0001',
            'payment_date' => '2026-12-25',
            'amount' => '-1000.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'correction_reason' => 'Switched to UPI',
            'recorded_by' => $admin->id,
        ]);
        $replacement = BookingPayment::create([
            'payment_reference' => 'PAY-EL-0003',
            'booking_id' => $agentBooking->id,
            'entry_type' => BookingPaymentEntryType::Replacement,
            'replacement_for_reversal_id' => $reversal->id,
            'root_payment_id' => $origPayment->id,
            'original_payment_reference_snapshot' => 'PAY-EL-0001',
            'payment_date' => '2026-12-25',
            'amount' => '900.00',
            'payment_mode' => BookingPaymentMode::Upi,
            'upi_provider' => UpiProvider::Gpay,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'correction_reason' => 'Switched to UPI',
            'recorded_by' => $admin->id,
        ]);

        $this->assertTrue($origPayment->reversal->is($reversal));
        $this->assertTrue($reversal->reversedPayment->is($origPayment));
        $this->assertTrue($reversal->replacement->is($replacement));
        $this->assertTrue($replacement->replacementForReversal->is($reversal));
        $this->assertTrue($replacement->rootPayment->is($origPayment));
        $this->assertCount(2, $origPayment->chainEntries);
        $this->assertCount(3, $agentBooking->payments);

        // Customer credit linked to source booking
        $credit = CustomerCredit::create([
            'credit_reference' => 'CRD-EL-0001',
            'source_booking_id' => $agentBooking->id,
            'source_booking_reference_snapshot' => 'BK-EL-0001',
            'customer_name' => 'Suresh',
            'customer_mobile' => '9876543210',
            'credit_date' => '2026-12-25',
            'credit_amount' => '150.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'collection_channel' => BookingCollectionChannel::OfficeAgency,
            'status' => CustomerCreditStatus::Unallocated,
            'admin_confirmed_by' => $admin->id,
            'admin_confirmed_at' => now(),
        ]);
        $this->assertTrue($credit->sourceBooking->is($agentBooking));
        $this->assertSame(CustomerCreditStatus::Unallocated, $credit->status);

        // Voucher, VoucherBooking, OwnerPayment
        $voucher = OwnerVoucher::create([
            'voucher_number' => 'VCH-EL-0001',
            'bus_id' => $bus->id,
            'owner_id' => $owner->id,
            'period_type' => OwnerVoucherPeriod::Last7Days,
            'period_start_date' => '2026-12-19',
            'period_end_date' => '2026-12-25',
            'workflow_status' => OwnerVoucherStatus::Draft,
            'settlement_status' => OwnerVoucherSettlementStatus::NotSettled,
            'bus_number_snapshot' => 'RJ-19-PA-1111',
            'owner_name_snapshot' => 'Ramawat Owner',
            'issue_date' => '2026-12-26',
            'created_by' => $admin->id,
        ]);
        $voucherBooking = OwnerVoucherBooking::create([
            'owner_voucher_id' => $voucher->id,
            'booking_id' => $agentBooking->id,
            'booking_reference_snapshot' => 'BK-EL-0001',
            'travel_date_snapshot' => '2026-12-25',
            'route_id_snapshot' => $route->id,
            'number_of_seats_snapshot' => 2,
            'gross_fare_snapshot' => '1000.00',
            'ldr_commission_snapshot' => '50.00',
            'agent_commission_snapshot' => '100.00',
            'net_owner_payable_snapshot' => '850.00',
        ]);
        $ownerPayment = OwnerPayment::create([
            'payment_reference' => 'OP-EL-0001',
            'owner_id' => $owner->id,
            'bus_id' => $bus->id,
            'owner_voucher_id' => $voucher->id,
            'payment_date' => '2026-12-26',
            'amount' => '400.00',
            'payment_mode' => BookingPaymentMode::BankTransfer,
            'bus_number_snapshot' => 'RJ-19-PA-1111',
            'owner_name_snapshot' => 'Ramawat Owner',
            'recorded_by' => $admin->id,
        ]);
        $this->assertTrue($voucher->bus->is($bus));
        $this->assertTrue($voucher->voucherBookings->contains($voucherBooking));
        $this->assertTrue($ownerPayment->owner->is($owner));
        $this->assertTrue($ownerPayment->bus->is($bus));
        $this->assertTrue($ownerPayment->ownerVoucher->is($voucher));

        // DailyBusSupply + SupplyItem enum cast
        $bedsheet = SupplyItem::where('code', SupplyItemCode::BedsheetSet->value)->firstOrFail();
        $this->assertSame(SupplyItemCode::BedsheetSet, $bedsheet->code);
        $this->assertSame('400.00', $bedsheet->default_rate);

        $supply = DailyBusSupply::create([
            'issue_date' => '2026-12-25',
            'bus_id' => $bus->id,
            'owner_id' => $owner->id,
            'supply_item_id' => $bedsheet->id,
            'bus_number_snapshot' => 'RJ-19-PA-1111',
            'owner_name_snapshot' => 'Ramawat Owner',
            'supply_item_name_snapshot' => 'Bedsheet Set',
            'quantity' => 1,
            'applied_rate' => '400.00',
            'total_amount' => '400.00',
            'issued_by' => $admin->id,
        ]);
        $this->assertTrue($supply->bus->is($bus));
        $this->assertTrue($supply->supplyItem->is($bedsheet));

        // OfficeExpense + OfficeExpenseCategory
        $rentCategory = OfficeExpenseCategory::where('slug', OfficeExpenseCategorySlug::OfficeRent->value)->firstOrFail();
        $this->assertSame(OfficeExpenseCategorySlug::OfficeRent, $rentCategory->slug);
        $expense = OfficeExpense::create([
            'expense_date' => '2026-12-25',
            'category_id' => $rentCategory->id,
            'category_name_snapshot' => 'Office Rent',
            'description' => 'December Office Rent',
            'amount' => '15000.00',
            'payment_mode' => BookingPaymentMode::BankTransfer,
            'created_by' => $admin->id,
        ]);
        $this->assertTrue($expense->category->is($rentCategory));

        // OtherOfficePayment isolation + Booking scope + DeletionLog
        $otherOfficeBooking = Booking::create([
            'booking_reference' => 'BK-OO-0001',
            'booking_type' => BookingType::OtherOffice,
            'travel_date' => '2026-12-25',
            'bus_id' => $bus->id,
            'route_id' => $route->id,
            'owner_id' => null,
            'other_office_id' => $otherOffice->id,
            'customer_name' => 'Mahesh',
            'customer_mobile' => '9988776655',
            'number_of_seats' => 1,
            'seat_numbers_summary' => 'S9',
            'fare_per_seat' => '1000.00',
            'total_fare' => '1000.00',
            'bus_number_snapshot' => 'RJ-19-PA-1111',
            'owner_name_snapshot' => null,
            'route_name_snapshot' => 'JODHPUR – JAIPUR',
            'other_office_name_snapshot' => 'Jodhpur Jain Partner',
            'ldr_commission_rate' => '10.00',
            'ldr_commission_amount' => '100.00',
            'agent_commission_rate' => '0.00',
            'agent_commission_amount' => '0.00',
            'other_office_share_rate' => '90.00',
            'other_office_share_amount' => '900.00',
            'owner_payable_before_supplies' => '0.00',
            'created_by' => $admin->id,
        ]);
        $this->assertNull($otherOfficeBooking->owner_id);
        $this->assertTrue($otherOfficeBooking->otherOffice->is($otherOffice));
        $this->assertSame(1, Booking::onlyDirectAndAgent()->count());
        $this->assertSame(1, Booking::onlyOtherOffice()->count());

        $otherPayment = OtherOfficePayment::create([
            'payment_reference' => 'OOP-EL-0001',
            'other_office_id' => $otherOffice->id,
            'payment_date' => '2026-12-26',
            'amount' => '900.00',
            'payment_mode' => BookingPaymentMode::Cash,
            'other_office_name_snapshot' => 'Jodhpur Jain Partner',
            'recorded_by' => $admin->id,
        ]);
        $this->assertTrue($otherPayment->otherOffice->is($otherOffice));
        $this->assertTrue($otherPayment->recordedBy->is($admin));

        $log = BookingDeletionLog::create([
            'booking_reference' => 'BK-DEL-0001',
            'deleted_by' => $admin->id,
            'deleted_at' => now(),
        ]);
        $this->assertTrue($log->deletedBy->is($admin));
        $this->assertInstanceOf(Carbon::class, $log->deleted_at);
    }
}
