<?php

namespace App\Models;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\CustomerCreditStatus;
use App\Enums\UpiProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCredit extends Model
{
    protected $table = 'customer_credits';

    protected $fillable = [
        'credit_reference',
        'source_booking_id',
        'source_booking_reference_snapshot',
        'customer_name',
        'customer_mobile',
        'credit_date',
        'credit_amount',
        'payment_mode',
        'upi_provider',
        'collection_channel',
        'transaction_reference',
        'status',
        'admin_confirmed_by',
        'admin_confirmed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'credit_date' => 'date',
            'credit_amount' => 'decimal:2',
            'payment_mode' => BookingPaymentMode::class,
            'upi_provider' => UpiProvider::class,
            'collection_channel' => BookingCollectionChannel::class,
            'status' => CustomerCreditStatus::class,
            'admin_confirmed_at' => 'datetime',
        ];
    }

    public function sourceBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'source_booking_id');
    }

    public function adminConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_confirmed_by');
    }
}
