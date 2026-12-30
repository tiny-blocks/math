<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Exceptions\NumberNotWellFormed;

use function floatval;
use function intval;
use function strlen;

final readonly class Literal
{
    private const string ZERO = '0';
    private const string POINT = '.';
    private const string PATTERN = '/^([+-]?(?=\.?\d)\d*(?:\.(\d*))?)(?:[eE]([+-]?\d+))?$/D';
    private const int MAXIMUM_EXPANSION = 10000;

    public static function toDigits(string $text): Digits
    {
        if (preg_match(self::PATTERN, $text, $parts) !== 1) {
            throw NumberNotWellFormed::becauseValueIsNotNumeric(value: $text);
        }

        $exponent = floatval(($parts[3] ?? ''));

        if (abs($exponent) > self::MAXIMUM_EXPANSION) {
            throw NumberNotWellFormed::becauseExponentIsTooLarge(value: $text, maximum: self::MAXIMUM_EXPANSION);
        }

        $places = (strlen(($parts[2] ?? '')) - intval($exponent));
        $mantissa = str_replace(self::POINT, '', $parts[1]);

        return Digits::of(
            scale: Scale::bounded(value: max(0, $places)),
            unscaled: Digits::normalized(
                text: str_pad($mantissa, (strlen($mantissa) - $places), self::ZERO)
            )
        );
    }
}
