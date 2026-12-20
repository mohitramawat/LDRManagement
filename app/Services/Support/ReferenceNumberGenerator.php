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

    public function ownerVoucherNumber(?string $busNumber = null): string
    {
        $digits = preg_replace('/\D+/', '', (string) $busNumber) ?? '';
        $busTag = $digits !== ''
            ? substr($digits, -4)
            : substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $busNumber)) ?? '', -4);

        if ($busTag !== '') {
            return $this->uniqueCode("VCH-{$busTag}", 'owner_vouchers', 'voucher_number', 4);
        }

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

    private function uniqueCode(string $prefix, string $table, string $column, int $suffixLength = 6): string
    {
        $date = Carbon::now()->format('Ymd');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = strtoupper(Str::random($suffixLength));
            $candidate = "{$prefix}-{$date}-{$suffix}";

            if (! DB::table($table)->where($column, $candidate)->exists()) {
                return $candidate;
            }
        }

        return substr("{$prefix}-{$date}-".strtoupper(Str::ulid()->toBase32()), 0, 32);
    }
}
