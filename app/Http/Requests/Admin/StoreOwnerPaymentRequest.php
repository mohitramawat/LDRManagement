<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Validation\Rule;

class StoreOwnerPaymentRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'owner_id' => ['nullable', 'integer', 'exists:bus_owners,id'],
            'owner_voucher_id' => ['nullable', 'integer', 'exists:owner_vouchers,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_mode' => ['required', Rule::enum(BookingPaymentMode::class)],
            'upi_provider' => ['nullable', 'prohibited_unless:payment_mode,upi', Rule::enum(UpiProvider::class)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'collected_by_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
