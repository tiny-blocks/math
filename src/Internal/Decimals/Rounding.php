<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\RoundingMode;

final readonly class Rounding
{
    private const string FIVE = '5';
    private const string ZERO = '0';
    private const string MINUS = '-';

    public static function nearest(
        int|string $whole,
        int $comparison,
        bool $isNegative,
        RoundingMode $roundingMode
    ): int|string {
        $roundsAwayFromZero = $roundingMode->roundsAwayFromZero(
            isEven: Arithmetic::isEven(value: $whole),
            comparison: $comparison,
            isNegative: $isNegative
        );

        return $roundsAwayFromZero ? Arithmetic::add(left: $whole, right: ($isNegative ? -1 : 1)) : $whole;
    }

    public static function trimmed(int|string $value, int $places, RoundingMode $roundingMode): int|string
    {
        $isNegative = Arithmetic::isNegative(value: $value);
        $padded = str_pad(ltrim((string)$value, self::MINUS), $places, self::ZERO, STR_PAD_LEFT);
        $kept = Arithmetic::compact(text: substr($padded, 0, -$places));
        $whole = $isNegative ? Arithmetic::negated(value: $kept) : $kept;
        $discarded = rtrim(substr($padded, -$places), self::ZERO);

        if ($discarded === '') {
            return $whole;
        }

        return Rounding::nearest(
            whole: $whole,
            comparison: strcmp($discarded, self::FIVE),
            isNegative: $isNegative,
            roundingMode: $roundingMode
        );
    }

    public static function quotient(
        int|string $numerator,
        int|string $denominator,
        RoundingMode $roundingMode
    ): int|string {
        $whole = Arithmetic::quotient(numerator: $numerator, denominator: $denominator);
        $remainder = Arithmetic::subtract(
            minuend: $numerator,
            subtrahend: Arithmetic::multiply(left: $whole, right: $denominator)
        );

        if ($remainder === 0) {
            return $whole;
        }

        return Rounding::nearest(
            whole: $whole,
            comparison: Arithmetic::compare(
                left: Arithmetic::multiply(left: Arithmetic::absolute(value: $remainder), right: 2),
                right: $denominator
            ),
            isNegative: Arithmetic::isNegative(value: $numerator),
            roundingMode: $roundingMode
        );
    }
}
