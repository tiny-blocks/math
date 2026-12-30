<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Bases;

use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\BaseOutOfRange;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;
use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\Internal\Decimals\Digits;

use function base_convert;
use function intval;
use function is_string;
use function log;
use function str_pad;
use function strlen;
use function strval;
use function substr_replace;

final readonly class PositionalBase
{
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const string BOUNDS = '2 to 36';
    private const int DECIMAL = 10;
    private const int MAXIMUM = 36;
    private const int MINIMUM = 2;
    private const string ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyz';
    private const int GROUP_BITS = PHP_INT_SIZE === 8 ? 62 : 30;

    private function __construct(private int $base)
    {
        if ($this->base < self::MINIMUM || $this->base > self::MAXIMUM) {
            throw BaseOutOfRange::becauseBaseIsOutsideBounds(base: $this->base, bounds: self::BOUNDS);
        }
    }

    public static function of(int $base): PositionalBase
    {
        return new PositionalBase(base: $base);
    }

    public function toText(Digits $digits): string
    {
        $text = '';
        $width = $this->groupWidth();
        $divisor = strval(($this->base ** $width));
        $remaining = Arithmetic::absolute(value: $digits->unscaled);
        $calculator = Calculators::active();

        while (is_string($remaining)) {
            $quotient = $calculator->quotient(numerator: $remaining, denominator: $divisor);
            $group = $calculator->subtract(
                minuend: $remaining,
                subtrahend: $calculator->multiply(left: $quotient, right: $divisor)
            );
            $padded = str_pad(base_convert($group, self::DECIMAL, $this->base), $width, self::ZERO, STR_PAD_LEFT);
            $text = substr_replace($text, $padded, 0, 0);
            $remaining = Arithmetic::compact(text: $quotient);
        }

        $text = substr_replace($text, base_convert((string)$remaining, self::DECIMAL, $this->base), 0, 0);

        return $digits->isNegative() ? substr_replace($text, self::MINUS, 0, 0) : $text;
    }

    public function toDigits(string $value): Digits
    {
        $isNegative = str_starts_with($value, self::MINUS);
        $magnitude = strtolower(substr($value, intval($isNegative)));
        $length = strspn($magnitude, substr(self::ALPHABET, 0, $this->base));

        if ($magnitude === '' || $length !== strlen($magnitude)) {
            throw NumberNotWellFormed::becauseValueIsNotNumeric(value: $value);
        }

        $width = $this->groupWidth();
        $multiplier = ($this->base ** $width);
        $groups = array_reverse(str_split(strrev($magnitude), $width));
        $unscaled = intval(strrev(array_shift($groups)), $this->base);

        foreach ($groups as $group) {
            $unscaled = Arithmetic::add(
                left: Arithmetic::multiply(left: $unscaled, right: $multiplier),
                right: intval(strrev($group), $this->base)
            );
        }

        return Digits::of(
            scale: 0,
            unscaled: $isNegative ? Arithmetic::negated(value: $unscaled) : $unscaled
        );
    }

    private function groupWidth(): int
    {
        return intval((self::GROUP_BITS / log($this->base, 2)));
    }
}
