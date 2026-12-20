<?php

namespace App\Models;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerPayment extends Model
{
    protected $table = 'owner_payments';

    protected $fillable = [
        'payment_reference',
        'owner_id',
        'bus_id',
        'owner_voucher_id',
        'payment_date',
        'amount',
        'payment_mode',
        'upi_provider',
        'transaction_reference',
        'collected_by_name',
        'bus_number_snapshot',
        'owner_name_snapshot',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'payment_mode' => BookingPaymentMode::class,
            'upi_provider' => UpiProvider::class,
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusOwner::class, 'owner_id');
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class, 'bus_id');
    }

    public function ownerVoucher(): BelongsTo
    {
        return $this->belongsTo(OwnerVoucher::class, 'owner_voucher_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
