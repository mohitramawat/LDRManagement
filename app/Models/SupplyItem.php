<?php

namespace App\Models;

use App\Enums\SupplyItemCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplyItem extends Model
{
    protected $table = 'supply_items';

    protected $fillable = [
        'code',
        'name',
        'default_rate',
        'daily_limit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'code' => SupplyItemCode::class,
            'default_rate' => 'decimal:2',
            'daily_limit' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function dailyBusSupplies(): HasMany
    {
        return $this->hasMany(DailyBusSupply::class, 'supply_item_id');
    }
}
