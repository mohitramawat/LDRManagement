<?php

namespace App\Enums;

enum OwnerVoucherStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft / Pending',
            self::Finalized => 'Finalized',
            self::Reopened => 'Reopened',
        };
    }
}
