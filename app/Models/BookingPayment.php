<?php

namespace App\Models;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentEntryType;
use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingPayment extends Model
{
    protected $table = 'booking_payments';

    protected $fillable = [
        'payment_reference',
        'booking_id',
        'entry_type',
        'reversed_payment_id',
        'replacement_for_reversal_id',
        'root_payment_id',
        'original_payment_reference_snapshot',
        'payment_date',
        'amount',
        'payment_mode',
        'upi_provider',
        'collection_channel',
        'transaction_reference',
        'correction_reason',
        'notes',
        'recorded_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => BookingPaymentEntryType::class,
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'payment_mode' => BookingPaymentMode::class,
            'upi_provider' => UpiProvider::class,
            'collection_channel' => BookingCollectionChannel::class,
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function reversedPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_payment_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversed_payment_id');
    }

    public function replacementForReversal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replacement_for_reversal_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'replacement_for_reversal_id');
    }

    public function rootPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'root_payment_id');
    }

    public function chainEntries(): HasMany
    {
        return $this->hasMany(self::class, 'root_payment_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
