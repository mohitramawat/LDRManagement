<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusOwner extends Model
{
    protected $table = 'bus_owners';

    protected $fillable = [
        'name',
        'phone',
        'alternate_phone',
        'email',
        'address',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function buses(): HasMany
    {
        return $this->hasMany(Bus::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'owner_id');
    }

    public function dailyBusSupplies(): HasMany
    {
        return $this->hasMany(DailyBusSupply::class, 'owner_id');
    }

    public function ownerVouchers(): HasMany
    {
        return $this->hasMany(OwnerVoucher::class, 'owner_id');
    }

    public function ownerPayments(): HasMany
    {
        return $this->hasMany(OwnerPayment::class, 'owner_id');
    }
}
