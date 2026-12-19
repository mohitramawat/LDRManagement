<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Validation\Rule;

class ReverseBookingPaymentRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', Rule::enum(BookingPaymentMode::class)],
            'upi_provider' => ['nullable', 'prohibited_unless:payment_mode,upi', Rule::enum(UpiProvider::class)],
            'collection_channel' => ['required', Rule::enum(BookingCollectionChannel::class)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'correction_reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
