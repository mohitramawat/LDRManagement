<?php

namespace App\Enums;

enum SupplyItemCode: string
{
    case BedsheetSet = 'bedsheet_set';
    case WaterBottleKit = 'water_bottle_kit';

    public function label(): string
    {
        return match ($this) {
            self::BedsheetSet => 'Bedsheet Set',
            self::WaterBottleKit => 'Water Bottle Kit',
        };
    }
}
