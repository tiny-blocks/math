<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\RoundingMode;

final readonly class Rounding
{
    private const string ONE = '1';
    private const string TWO = '2';
    private const string FIVE = '5';
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const string MINUS_ONE = '-1';
    private const string MINUS_ZERO = '-0';

    public function nearest(string $whole, int $comparison, RoundingMode $roundingMode): string
    {
        $kept = $whole === self::MINUS_ZERO ? self::ZERO : $whole;
        $isNegative = str_starts_with($whole, self::MINUS);
        $roundsAwayFromZero = $roundingMode->roundsAwayFromZero(
            isEven: Digits::of(scale: Scale::zero(), unscaled: $kept)->isEven(),
            comparison: $comparison,
            isNegative: $isNegative
        );
        $unit = $isNegative ? self::MINUS_ONE : self::ONE;

        return $roundsAwayFromZero ? Calculators::active()->add(left: $kept, right: $unit) : $kept;
    }

    public function trimmed(string $value, int $places, RoundingMode $roundingMode): string
    {
        $magnitude = ltrim($value, self::MINUS);
        $padded = str_pad($magnitude, ($places + 1), self::ZERO, STR_PAD_LEFT);
        $kept = substr($padded, 0, -$places);
        $whole = $magnitude === $value ? $kept : substr_replace($kept, self::MINUS, 0, 0);
        $discarded = rtrim(substr($padded, -$places), self::ZERO);

        if ($discarded === '') {
            return $whole;
        }

        return $this->nearest(
            whole: $whole,
            comparison: strcmp($discarded, self::FIVE),
            roundingMode: $roundingMode
        );
    }

    public function quotient(string $numerator, string $denominator, RoundingMode $roundingMode): string
    {
        $calculator = Calculators::active();
        $whole = $calculator->quotient(numerator: $numerator, denominator: $denominator);
        $remainder = $calculator->subtract(
            minuend: $numerator,
            subtrahend: $calculator->multiply(left: $whole, right: $denominator)
        );

        if ($remainder === self::ZERO) {
            return $whole;
        }

        $template = '%s%s';

        return $this->nearest(
            whole: sprintf(
                $template,
                str_starts_with($numerator, self::MINUS) ? self::MINUS : '',
                ltrim($whole, self::MINUS)
            ),
            comparison: $calculator->compare(
                left: $calculator->multiply(left: ltrim($remainder, self::MINUS), right: self::TWO),
                right: $denominator
            ),
            roundingMode: $roundingMode
        );
    }
}
