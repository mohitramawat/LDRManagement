<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerVoucherBooking extends Model
{
    protected $table = 'owner_voucher_bookings';

    protected $fillable = [
        'owner_voucher_id',
        'booking_id',
        'booking_reference_snapshot',
        'booking_type_snapshot',
        'online_platform_name_snapshot',
        'travel_date_snapshot',
        'route_id_snapshot',
        'route_name_snapshot',
        'number_of_seats_snapshot',
        'gross_fare_snapshot',
        'ldr_commission_snapshot',
        'agent_commission_snapshot',
        'platform_commission_snapshot',
        'net_owner_payable_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'travel_date_snapshot' => 'date',
            'route_id_snapshot' => 'integer',
            'number_of_seats_snapshot' => 'integer',
            'gross_fare_snapshot' => 'decimal:2',
            'ldr_commission_snapshot' => 'decimal:2',
            'agent_commission_snapshot' => 'decimal:2',
            'platform_commission_snapshot' => 'decimal:2',
            'net_owner_payable_snapshot' => 'decimal:2',
        ];
    }

    public function ownerVoucher(): BelongsTo
    {
        return $this->belongsTo(OwnerVoucher::class, 'owner_voucher_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
