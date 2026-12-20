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
        'current_route_id',
        'online_office_commission_rate',
        'bus_number',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'online_office_commission_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function effectiveOnlineOfficeCommissionRate(): string
    {
        return $this->online_office_commission_rate !== null
            ? number_format((float) $this->online_office_commission_rate, 2, '.', '')
            : '10.00';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusOwner::class, 'owner_id');
    }

    public function currentRoute(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'current_route_id');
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
