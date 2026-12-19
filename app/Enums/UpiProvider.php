<?php

namespace App\Enums;

enum UpiProvider: string
{
    case Gpay = 'gpay';
    case Phonepe = 'phonepe';
    case Paytm = 'paytm';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Gpay => 'GPay',
            self::Phonepe => 'PhonePe',
            self::Paytm => 'Paytm',
            self::Other => 'Other',
        };
    }
}
