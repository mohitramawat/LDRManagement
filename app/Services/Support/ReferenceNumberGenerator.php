<?php

namespace App\Services\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferenceNumberGenerator
{
    public function bookingReference(): string
    {
        return $this->uniqueCode('BK', 'bookings', 'booking_reference');
    }

    public function bookingPaymentReference(): string
    {
        return $this->uniqueCode('PAY', 'booking_payments', 'payment_reference');
    }

    public function customerCreditReference(): string
    {
        return $this->uniqueCode('CRD', 'customer_credits', 'credit_reference');
    }

    public function ownerVoucherNumber(): string
    {
        return $this->uniqueCode('VCH', 'owner_vouchers', 'voucher_number');
    }

    public function ownerPaymentReference(): string
    {
        return $this->uniqueCode('OP', 'owner_payments', 'payment_reference');
    }

    public function otherOfficePaymentReference(): string
    {
        return $this->uniqueCode('OOP', 'other_office_payments', 'payment_reference');
    }

    private function uniqueCode(string $prefix, string $table, string $column): string
    {
        $date = Carbon::now()->format('Ymd');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = strtoupper(Str::random(6));
            $candidate = "{$prefix}-{$date}-{$suffix}";

            if (! DB::table($table)->where($column, $candidate)->exists()) {
                return $candidate;
            }
        }

        return "{$prefix}-{$date}-".strtoupper(Str::ulid()->toBase32());
    }
}
