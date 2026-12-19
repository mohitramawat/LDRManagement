<?php

namespace App\Enums;

enum OwnerVoucherSettlementStatus: string
{
    case NotSettled = 'not_settled';
    case Settled = 'settled';

    public function label(): string
    {
        return match ($this) {
            self::NotSettled => 'Not Settled',
            self::Settled => 'Settled',
        };
    }
}
