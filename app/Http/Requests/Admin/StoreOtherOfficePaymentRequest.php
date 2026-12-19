<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Validation\Rule;

class StoreOtherOfficePaymentRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'other_office_id' => ['required', 'integer', 'exists:other_offices,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_mode' => ['required', Rule::enum(BookingPaymentMode::class)],
            'upi_provider' => ['nullable', 'prohibited_unless:payment_mode,upi', Rule::enum(UpiProvider::class)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
