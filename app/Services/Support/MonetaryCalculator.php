<?php

namespace App\Services\Support;

use InvalidArgumentException;

class MonetaryCalculator
{
    public static function normalize(string|int|float $amount): string
    {
        return self::roundHalfUp2((string) $amount);
    }

    public static function add(string|int|float $left, string|int|float $right): string
    {
        return self::roundHalfUp2(bcadd(self::normalize($left), self::normalize($right), 4));
    }

    public static function sub(string|int|float $left, string|int|float $right): string
    {
        return self::roundHalfUp2(bcsub(self::normalize($left), self::normalize($right), 4));
    }

    public static function mul(string|int|float $left, string|int|float $right): string
    {
        return self::roundHalfUp2(bcmul((string) $left, (string) $right, 6));
    }

    public static function negate(string|int|float $amount): string
    {
        $normalized = self::normalize($amount);

        if (bccomp($normalized, '0.00', 2) === 0) {
            return '0.00';
        }

        return str_starts_with($normalized, '-')
            ? substr($normalized, 1)
            : '-'.$normalized;
    }

    public static function percent(string|int|float $baseAmount, string|int|float $ratePercent): string
    {
        $scaled = bcdiv(bcmul(self::normalize($baseAmount), (string) $ratePercent, 6), '100', 6);

        return self::roundHalfUp2($scaled);
    }

    public static function cmp(string|int|float $left, string|int|float $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), 2);
    }

    public static function maxZero(string|int|float $amount): string
    {
        $normalized = self::normalize($amount);

        return bccomp($normalized, '0.00', 2) > 0 ? $normalized : '0.00';
    }

    public static function isPositive(string|int|float $amount): bool
    {
        return bccomp(self::normalize($amount), '0.00', 2) > 0;
    }

    /**
     * Exact base-10 half-up rounding to 2 decimal places using bcmath strings.
     */
    private static function roundHalfUp2(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || ! preg_match('/^-?\d+(\.\d+)?$/', $trimmed)) {
            throw new InvalidArgumentException("Invalid monetary amount: {$value}");
        }

        $isNegative = str_starts_with($trimmed, '-');
        $unsigned = $isNegative ? substr($trimmed, 1) : $trimmed;
        [$intPart, $fracPart] = array_pad(explode('.', $unsigned, 2), 2, '');

        $padded = str_pad($fracPart, 3, '0');
        $twoDecimals = $intPart.'.'.substr($padded, 0, 2);
        $thirdDigit = (int) $padded[2];

        if ($thirdDigit >= 5) {
            $twoDecimals = bcadd($twoDecimals, '0.01', 2);
        } else {
            $twoDecimals = bcadd($twoDecimals, '0.00', 2);
        }

        if ($isNegative && bccomp($twoDecimals, '0.00', 2) > 0) {
            return '-'.$twoDecimals;
        }

        return $twoDecimals;
    }
}
