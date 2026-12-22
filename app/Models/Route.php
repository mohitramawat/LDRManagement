<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Route extends Model
{
    protected $table = 'routes';

    protected $fillable = [
        'route_name',
        'origin_city',
        'destination_city',
        'is_active',
        'is_master_route',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_master_route' => 'boolean',
        ];
    }

    public function originCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'origin_city', 'name');
    }

    public function destinationCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'destination_city', 'name');
    }

    public function buses(): HasMany
    {
        return $this->hasMany(Bus::class, 'current_route_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'route_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class, 'route_id');
    }
}
