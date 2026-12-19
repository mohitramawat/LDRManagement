<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bus extends Model
{
    protected $table = 'buses';

    protected $fillable = [
        'owner_id',
        'bus_number',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusOwner::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'bus_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class, 'bus_id');
    }

    public function dailyBusSupplies(): HasMany
    {
        return $this->hasMany(DailyBusSupply::class, 'bus_id');
    }

    public function ownerVouchers(): HasMany
    {
        return $this->hasMany(OwnerVoucher::class, 'bus_id');
    }

    public function ownerPayments(): HasMany
    {
        return $this->hasMany(OwnerPayment::class, 'bus_id');
    }
}
