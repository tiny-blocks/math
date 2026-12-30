<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal;

use TinyBlocks\Math\Calculators;

use function intval;
use function is_int;
use function strcmp;
use function strlen;
use function strval;

final readonly class Arithmetic
{
    private const int ONE = 1;
    private const int TEN = 10;
    private const int ZERO = 0;
    private const string MINUS = '-';
    private const string FILLER = '0';
    private const string LARGEST = (string)PHP_INT_MAX;
    private const string SMALLEST = (string)PHP_INT_MIN;
    private const string EVEN_DIGITS = '02468';
    private const int LONGEST_LENGTH = 20;
    private const int EXACT_FLOAT_ROOT = 4503599627370496;
    private const int UNCERTAIN_LENGTH = 19;

    public static function add(int|string $left, int|string $right): int|string
    {
        $sum = is_int($left) && is_int($right) ? (intval($left) + intval($right)) : null;

        return is_int($sum)
            ? $sum
            : Arithmetic::compact(text: Calculators::active()->add(left: (string)$left, right: (string)$right));
    }

    public static function power(int|string $base, int $exponent): int|string
    {
        $power = is_int($base) ? ($base ** $exponent) : null;

        return is_int($power)
            ? $power
            : Arithmetic::compact(text: Calculators::active()->power(base: (string)$base, exponent: $exponent));
    }

    public static function tenTo(int $exponent): int|string
    {
        return Arithmetic::shifted(value: self::ONE, places: $exponent);
    }

    public static function isEven(int|string $value): bool
    {
        return str_contains(self::EVEN_DIGITS, substr((string)$value, -1));
    }

    public static function compact(string $text): int|string
    {
        $length = strlen($text);
        $limit = $length === self::LONGEST_LENGTH ? self::SMALLEST : self::LARGEST;

        return $length < self::UNCERTAIN_LENGTH || ($length <= self::LONGEST_LENGTH && strcmp($text, $limit) <= 0)
            ? intval($text)
            : $text;
    }

    public static function compare(int|string $left, int|string $right): int
    {
        return is_int($left) && is_int($right)
            ? ($left <=> $right)
            : Calculators::active()->compare(left: (string)$left, right: (string)$right);
    }

    public static function negated(int|string $value): int|string
    {
        if (is_int($value)) {
            return Arithmetic::subtract(minuend: self::ZERO, subtrahend: $value);
        }

        return str_starts_with($value, self::MINUS)
            ? substr($value, 1)
            : Arithmetic::compact(text: substr_replace($value, self::MINUS, 0, 0));
    }

    public static function shifted(int|string $value, int $places): int|string
    {
        if ($value === self::ZERO) {
            return $value;
        }

        $shifted = is_int($value) ? ($value * (self::TEN ** $places)) : null;

        if (is_int($shifted)) {
            return $shifted;
        }

        $digits = (string)$value;

        return str_pad($digits, (strlen($digits) + $places), self::FILLER);
    }

    public static function absolute(int|string $value): int|string
    {
        return Arithmetic::isNegative(value: $value) ? Arithmetic::negated(value: $value) : $value;
    }

    public static function multiply(int|string $left, int|string $right): int|string
    {
        $product = is_int($left) && is_int($right) ? (intval($left) * intval($right)) : null;

        return is_int($product)
            ? $product
            : Arithmetic::compact(text: Calculators::active()->multiply(left: (string)$left, right: (string)$right));
    }

    public static function quotient(int|string $numerator, int|string $denominator): int|string
    {
        return is_int($numerator) && is_int($denominator) && $denominator > self::ZERO
            ? intdiv($numerator, $denominator)
            : Arithmetic::compact(text: Calculators::active()->quotient(
                numerator: (string)$numerator,
                denominator: (string)$denominator
            ));
    }

    public static function subtract(int|string $minuend, int|string $subtrahend): int|string
    {
        $difference = is_int($minuend) && is_int($subtrahend)
            ? (intval($minuend) - intval($subtrahend))
            : null;

        return is_int($difference)
            ? $difference
            : Arithmetic::compact(text: Calculators::active()->subtract(
                minuend: (string)$minuend,
                subtrahend: (string)$subtrahend
            ));
    }

    public static function confirmed(string $text): int|string
    {
        $value = Arithmetic::compact(text: $text);

        return strval($value) === $text ? $value : $text;
    }

    public static function remainder(int|string $numerator, int|string $denominator): int|string
    {
        return is_int($numerator) && is_int($denominator) && $denominator > self::ZERO
            ? ($numerator % $denominator)
            : Arithmetic::compact(text: Calculators::active()->remainder(
                numerator: (string)$numerator,
                denominator: (string)$denominator
            ));
    }

    public static function shortened(int|string $value, int $places): int|string
    {
        $digits = (string)$value;

        return Arithmetic::compact(text: substr($digits, 0, max(0, (strlen($digits) - $places))));
    }

    public static function isNegative(int|string $value): bool
    {
        return is_int($value) ? $value < self::ZERO : str_starts_with($value, self::MINUS);
    }

    public static function squareRoot(int|string $radicand): int|string
    {
        return is_int($radicand) && $radicand >= self::ZERO && $radicand < self::EXACT_FLOAT_ROOT
            ? intval(sqrt($radicand))
            : Arithmetic::compact(text: Calculators::active()->squareRoot(radicand: (string)$radicand));
    }
}
