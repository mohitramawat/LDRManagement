<?php

namespace Tests\Unit;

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
use App\Services\Support\MonetaryCalculator;
use PHPUnit\Framework\TestCase;

class DomainModelFoundationTest extends TestCase
{
    public function test_all_19_models_have_expected_tables_primary_keys_and_timestamps(): void
    {
        $expected = [
            BusOwner::class => ['bus_owners', 'id', true],
            Route::class => ['routes', 'id', true],
            TravelAgent::class => ['travel_agents', 'id', true],
            OtherOffice::class => ['other_offices', 'id', true],
            SupplyItem::class => ['supply_items', 'id', true],
            OfficeExpenseCategory::class => ['office_expense_categories', 'id', true],
            Bus::class => ['buses', 'id', true],
            OfficeExpense::class => ['office_expenses', 'id', true],
            DailyBusSupply::class => ['daily_bus_supplies', 'id', true],
            Booking::class => ['bookings', 'id', true],
            OwnerVoucher::class => ['owner_vouchers', 'id', true],
            BookingSeat::class => ['booking_seats', 'id', true],
            BookingPayment::class => ['booking_payments', 'id', true],
            CustomerCredit::class => ['customer_credits', 'id', true],
            OwnerVoucherBooking::class => ['owner_voucher_bookings', 'id', true],
            OwnerPayment::class => ['owner_payments', 'id', true],
            OtherOfficePayment::class => ['other_office_payments', 'id', true],
            BookingDeletionLog::class => ['booking_deletion_logs', 'id', false],
            City::class => ['cities', 'id', true],
        ];

        $this->assertCount(19, $expected);

        foreach ($expected as $modelClass => [$table, $pk, $usesTimestamps]) {
            $model = new $modelClass();
            $this->assertSame($table, $model->getTable(), "Unexpected table for {$modelClass}");
            $this->assertSame($pk, $model->getKeyName(), "Unexpected primary key for {$modelClass}");
            $this->assertSame($usesTimestamps, $model->usesTimestamps(), "Unexpected timestamps config for {$modelClass}");
            $this->assertFalse(in_array('passenger_notes', $model->getFillable(), true));
        }

        // Verify OtherOfficePayment maintains strict isolation from BusOwner relationships
        $this->assertFalse(method_exists(OtherOfficePayment::class, 'owner'));
        $this->assertFalse(method_exists(OtherOfficePayment::class, 'busOwner'));
        $this->assertFalse(method_exists(OtherOfficePayment::class, 'ownerVoucher'));
    }

    public function test_backed_enums_match_approved_schema_values(): void
    {
        $this->assertSame(['direct_office', 'agent', 'other_office'], array_column(BookingType::cases(), 'value'));
        $this->assertSame(['cash', 'upi', 'bank_transfer', 'card', 'other'], array_column(BookingPaymentMode::cases(), 'value'));
        $this->assertSame(['gpay', 'phonepe', 'paytm', 'other'], array_column(UpiProvider::cases(), 'value'));
        $this->assertSame(['office_agency', 'direct_owner_driver'], array_column(BookingCollectionChannel::cases(), 'value'));
        $this->assertSame(['payment', 'reversal', 'replacement'], array_column(BookingPaymentEntryType::cases(), 'value'));
        $this->assertSame(['unallocated', 'resolved'], array_column(CustomerCreditStatus::cases(), 'value'));
        $this->assertSame(['draft', 'finalized', 'reopened'], array_column(OwnerVoucherStatus::cases(), 'value'));
        $this->assertSame(['not_settled', 'settled'], array_column(OwnerVoucherSettlementStatus::cases(), 'value'));
        $this->assertSame(['last_7_days', 'last_10_days', 'one_month', 'custom'], array_column(OwnerVoucherPeriod::cases(), 'value'));
        $this->assertSame(['bedsheet_set', 'water_bottle_kit'], array_column(SupplyItemCode::cases(), 'value'));
        $this->assertSame([
            'office_rent',
            'electricity',
            'tea_pantry',
            'internet_phone',
            'stationery',
            'inventory',
            'cleaning_materials',
            'other_office_expenses',
        ], array_column(OfficeExpenseCategorySlug::cases(), 'value'));
    }

    public function test_monetary_calculator_uses_exact_half_up_decimal_precision(): void
    {
        $this->assertSame('1000.00', MonetaryCalculator::mul(2, '500'));
        $this->assertSame('100.00', MonetaryCalculator::percent('1000.00', '10.00'));
        $this->assertSame('12.35', MonetaryCalculator::percent('246.90', '5.00')); // 12.345 -> 12.35
        $this->assertSame('-950.00', MonetaryCalculator::negate('950.00'));
        $this->assertSame('0.00', MonetaryCalculator::maxZero('-40.00'));
    }
}
