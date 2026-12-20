<?php

namespace App\Enums;

enum BookingType: string
{
    case DirectOffice = 'direct_office';
    case Agent = 'agent';
    case OtherOffice = 'other_office';
    case OnlinePlatform = 'online_platform';

    public function label(): string
    {
        return match ($this) {
            self::DirectOffice => 'Direct Office',
            self::Agent => 'Agent',
            self::OtherOffice => 'Other Office',
            self::OnlinePlatform => 'Online Platform',
        };
    }

    public function isOwnerEligible(): bool
    {
        return $this !== self::OtherOffice;
    }

    public function isOnline(): bool
    {
        return $this === self::OnlinePlatform;
    }
}
