<?php

namespace App\Enums;

enum BookingType: string
{
    case DirectOffice = 'direct_office';
    case Agent = 'agent';
    case OtherOffice = 'other_office';

    public function label(): string
    {
        return match ($this) {
            self::DirectOffice => 'Direct Office',
            self::Agent => 'Agent',
            self::OtherOffice => 'Other Office',
        };
    }
}
