<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Validation\Rule;

class UpdateBookingPaymentRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'payment_date' => ['sometimes', 'date'],
            'payment_mode' => ['sometimes', Rule::enum(BookingPaymentMode::class)],
            'upi_provider' => ['nullable', Rule::enum(UpiProvider::class)],
            'collection_channel' => ['sometimes', Rule::enum(BookingCollectionChannel::class)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
