<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Bases;

use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\BaseOutOfRange;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;
use TinyBlocks\Math\Internal\Decimals\Digits;
use TinyBlocks\Math\Internal\Decimals\Scale;

final readonly class PositionalBase
{
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const string BOUNDS = '2 to 36';
    private const int DECIMAL = 10;
    private const int MAXIMUM = 36;
    private const int MINIMUM = 2;
    private const string ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyz';
    private const int GROUP_WIDTH = PHP_INT_SIZE === 8 ? 11 : 5;
    private const int NATIVE_LENGTH = PHP_INT_SIZE === 8 ? 18 : 9;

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
        $calculator = Calculators::active();
        $remaining = ltrim($digits->unscaled, self::MINUS);
        $divisor = strval(($this->base ** self::GROUP_WIDTH));
        $groups = [];

        while (strlen($remaining) > self::NATIVE_LENGTH) {
            $group = $calculator->remainder(numerator: $remaining, denominator: $divisor);
            $groups[] = str_pad(
                base_convert($group, self::DECIMAL, $this->base),
                self::GROUP_WIDTH,
                self::ZERO,
                STR_PAD_LEFT
            );
            $remaining = $calculator->quotient(numerator: $remaining, denominator: $divisor);
        }

        $groups[] = base_convert($remaining, self::DECIMAL, $this->base);
        $groups[] = $digits->isNegative() ? self::MINUS : '';

        return implode('', array_reverse($groups));
    }

    public function toDigits(string $value): Digits
    {
        $isNegative = str_starts_with($value, self::MINUS);
        $magnitude = strtolower(substr($value, intval($isNegative)));
        $length = strspn($magnitude, substr(self::ALPHABET, 0, $this->base));

        if ($magnitude === '' || $length !== strlen($magnitude)) {
            throw NumberNotWellFormed::becauseValueIsNotNumeric(value: $value);
        }

        $calculator = Calculators::active();
        $multiplier = strval(($this->base ** self::GROUP_WIDTH));
        $groups = array_reverse(str_split(strrev($magnitude), self::GROUP_WIDTH));
        $unscaled = strval(intval(strrev(array_shift($groups)), $this->base));

        foreach ($groups as $group) {
            $unscaled = $calculator->add(
                left: $calculator->multiply(left: $unscaled, right: $multiplier),
                right: strval(intval(strrev($group), $this->base))
            );
        }

        return Digits::of(
            scale: Scale::zero(),
            unscaled: $isNegative ? $calculator->subtract(minuend: self::ZERO, subtrahend: $unscaled) : $unscaled
        );
    }
}
