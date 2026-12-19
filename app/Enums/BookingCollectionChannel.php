<?php

namespace App\Enums;

enum BookingCollectionChannel: string
{
    case OfficeAgency = 'office_agency';
    case DirectOwnerDriver = 'direct_owner_driver';

    public function label(): string
    {
        return match ($this) {
            self::OfficeAgency => 'Office / Agency',
            self::DirectOwnerDriver => 'Direct Owner / Driver',
        };
    }
}
