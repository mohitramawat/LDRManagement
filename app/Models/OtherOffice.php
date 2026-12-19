<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OtherOffice extends Model
{
    protected $table = 'other_offices';

    protected $fillable = [
        'office_name',
        'contact_person',
        'phone',
        'notes',
        'is_settled',
        'settled_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_settled' => 'boolean',
            'settled_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'other_office_id');
    }

    public function otherOfficePayments(): HasMany
    {
        return $this->hasMany(OtherOfficePayment::class, 'other_office_id');
    }
}
