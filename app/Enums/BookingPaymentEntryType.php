<?php

namespace App\Enums;

enum BookingPaymentEntryType: string
{
    case Payment = 'payment';
    case Reversal = 'reversal';
    case Replacement = 'replacement';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Payment',
            self::Reversal => 'Reversal',
            self::Replacement => 'Replacement',
        };
    }
}
