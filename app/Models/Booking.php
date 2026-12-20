<?php

namespace App\Models;

use App\Enums\BookingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const DEFAULT_ONLINE_PLATFORM_RATE = '15.00';

    public const DEFAULT_ONLINE_OFFICE_RATE = '10.00';

    /** @var array<int, string> */
    public const ONLINE_PLATFORMS = [
        'RedBus',
        'AbhiBus',
        'MakeMyTrip',
        'Paytm',
        'Other',
    ];

    protected $table = 'bookings';

    protected $fillable = [
        'booking_reference',
        'booking_type',
        'travel_date',
        'bus_id',
        'route_id',
        'owner_id',
        'travel_agent_id',
        'other_office_id',
        'customer_name',
        'customer_mobile',
        'number_of_seats',
        'seat_numbers_summary',
        'fare_per_seat',
        'total_fare',
        'bus_number_snapshot',
        'owner_name_snapshot',
        'route_name_snapshot',
        'agent_name_snapshot',
        'other_office_name_snapshot',
        'online_platform_name',
        'ldr_commission_rate',
        'ldr_commission_amount',
        'agent_commission_rate',
        'agent_commission_amount',
        'platform_commission_rate',
        'platform_commission_amount',
        'other_office_share_rate',
        'other_office_share_amount',
        'owner_payable_before_supplies',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'booking_type' => BookingType::class,
            'travel_date' => 'date',
            'number_of_seats' => 'integer',
            'fare_per_seat' => 'decimal:2',
            'total_fare' => 'decimal:2',
            'ldr_commission_rate' => 'decimal:2',
            'ldr_commission_amount' => 'decimal:2',
            'agent_commission_rate' => 'decimal:2',
            'agent_commission_amount' => 'decimal:2',
            'platform_commission_rate' => 'decimal:2',
            'platform_commission_amount' => 'decimal:2',
            'other_office_share_rate' => 'decimal:2',
            'other_office_share_amount' => 'decimal:2',
            'owner_payable_before_supplies' => 'decimal:2',
        ];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class, 'bus_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'route_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusOwner::class, 'owner_id');
    }

    public function travelAgent(): BelongsTo
    {
        return $this->belongsTo(TravelAgent::class, 'travel_agent_id');
    }

    public function otherOffice(): BelongsTo
    {
        return $this->belongsTo(OtherOffice::class, 'other_office_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class, 'booking_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->seats();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class, 'booking_id');
    }

    public function bookingPayments(): HasMany
    {
        return $this->payments();
    }

    public function customerCredits(): HasMany
    {
        return $this->hasMany(CustomerCredit::class, 'source_booking_id');
    }

    public function ownerVoucherBookings(): HasMany
    {
        return $this->hasMany(OwnerVoucherBooking::class, 'booking_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeOnlyDirectAndAgent(Builder $query): Builder
    {
        return $query->whereIn('booking_type', [
            BookingType::DirectOffice->value,
            BookingType::Agent->value,
        ]);
    }

    public function scopeOnlyOwnerPayable(Builder $query): Builder
    {
        return $query->whereIn('booking_type', [
            BookingType::DirectOffice->value,
            BookingType::Agent->value,
            BookingType::OnlinePlatform->value,
        ]);
    }

    public function scopeOnlyOtherOffice(Builder $query): Builder
    {
        return $query->where('booking_type', BookingType::OtherOffice->value);
    }
}
