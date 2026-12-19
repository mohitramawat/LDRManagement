<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Validation\Rule;

class StoreBookingPaymentRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', Rule::enum(BookingPaymentMode::class)],
            'upi_provider' => ['nullable', 'prohibited_unless:payment_mode,upi', Rule::enum(UpiProvider::class)],
            'collection_channel' => ['required', Rule::enum(BookingCollectionChannel::class)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'confirm_excess_credit' => ['sometimes', 'boolean'],
        ];
    }
}
