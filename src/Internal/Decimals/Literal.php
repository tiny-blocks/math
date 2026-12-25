<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Exceptions\NumberNotWellFormed;

final readonly class Literal
{
    private const string ZERO = '0';
    private const string PATTERN = '/^([+-]?)(?=\.?\d)(\d*)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D';
    private const int MAXIMUM_EXPANSION = 10000;

    public function toDigits(string $text): Digits
    {
        if (preg_match(self::PATTERN, $text, $parts) !== 1) {
            throw NumberNotWellFormed::becauseValueIsNotNumeric(value: $text);
        }

        $exponent = intval(($parts[4] ?? ''));

        if (abs($exponent) > self::MAXIMUM_EXPANSION) {
            throw NumberNotWellFormed::becauseExponentIsTooLarge(value: $text, maximum: self::MAXIMUM_EXPANSION);
        }

        $fractional = ($parts[3] ?? '');
        $places = (strlen($fractional) - $exponent);
        $template = '%s%s%s%s';
        $padding = str_repeat(self::ZERO, max(0, -$places));

        return Digits::of(
            scale: Scale::of(value: max(0, $places)),
            unscaled: Digits::normalized(text: sprintf($template, $parts[1], $parts[2], $fractional, $padding))
        );
    }
}
