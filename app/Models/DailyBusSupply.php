<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyBusSupply extends Model
{
    protected $table = 'daily_bus_supplies';

    protected $fillable = [
        'issue_date',
        'bus_id',
        'owner_id',
        'supply_item_id',
        'bus_number_snapshot',
        'owner_name_snapshot',
        'supply_item_name_snapshot',
        'quantity',
        'applied_rate',
        'total_amount',
        'notes',
        'issued_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'quantity' => 'integer',
            'applied_rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class, 'bus_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BusOwner::class, 'owner_id');
    }

    public function supplyItem(): BelongsTo
    {
        return $this->belongsTo(SupplyItem::class, 'supply_item_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
