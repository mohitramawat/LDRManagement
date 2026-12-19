<?php

namespace App\Enums;

enum OwnerVoucherPeriod: string
{
    case Last7Days = 'last_7_days';
    case Last10Days = 'last_10_days';
    case OneMonth = 'one_month';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Last7Days => 'Last 7 Days',
            self::Last10Days => 'Last 10 Days',
            self::OneMonth => 'One Month',
            self::Custom => 'Custom Date Range',
        };
    }
}
