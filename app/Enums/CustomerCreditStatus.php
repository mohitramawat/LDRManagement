<?php

namespace App\Enums;

enum CustomerCreditStatus: string
{
    case Unallocated = 'unallocated';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Unallocated => 'Unallocated',
            self::Resolved => 'Resolved',
        };
    }
}
