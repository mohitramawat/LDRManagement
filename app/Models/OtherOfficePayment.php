<?php

namespace App\Models;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtherOfficePayment extends Model
{
    protected $table = 'other_office_payments';

    protected $fillable = [
        'payment_reference',
        'other_office_id',
        'payment_date',
        'amount',
        'payment_mode',
        'upi_provider',
        'transaction_reference',
        'other_office_name_snapshot',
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

    public function otherOffice(): BelongsTo
    {
        return $this->belongsTo(OtherOffice::class, 'other_office_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
