<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Backends;

use DivisionByZeroError;
use TinyBlocks\Math\Calculator;
use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NegativeExponent;
use TinyBlocks\Math\Exceptions\NegativeRoot;

use function floatval;
use function intval;
use function strlen;
use function strval;

final readonly class NativeCalculator implements Calculator
{
    private const string ZERO = '0';
    private const int WIDE_LENGTH = 19;
    private const int REQUIRED_INTEGER_SIZE = 8;

    public function add(string $left, string $right): string
    {
        if (max(strlen($left), strlen($right)) >= self::WIDE_LENGTH) {
            return Signed::of(value: $left)->plus(other: Signed::of(value: $right))->toText();
        }

        return strval((intval($left) + intval($right)));
    }

    public function power(string $base, int $exponent): string
    {
        if ($exponent < 0) {
            throw NegativeExponent::becauseExponentIsNegative(exponent: $exponent);
        }

        if ((strlen($base) * $exponent) >= self::WIDE_LENGTH) {
            return Signed::of(value: $base)->power(exponent: $exponent)->toText();
        }

        return strval((intval($base) ** $exponent));
    }

    public function compare(string $left, string $right): int
    {
        if (max(strlen($left), strlen($right)) >= self::WIDE_LENGTH) {
            return Signed::of(value: $left)->compareTo(other: Signed::of(value: $right));
        }

        return (intval($left) <=> intval($right));
    }

    public function multiply(string $left, string $right): string
    {
        if ((strlen($left) + strlen($right)) >= self::WIDE_LENGTH) {
            return Signed::of(value: $left)->multipliedBy(other: Signed::of(value: $right))->toText();
        }

        return strval((intval($left) * intval($right)));
    }

    public function quotient(string $numerator, string $denominator): string
    {
        try {
            return max(strlen($numerator), strlen($denominator)) >= self::WIDE_LENGTH
                ? Signed::of(value: $numerator)->quotientBy(divisor: Signed::of(value: $denominator))->toText()
                : strval(intdiv(intval($numerator), intval($denominator)));
        } catch (DivisionByZeroError) {
            throw DivisionByZero::becauseDivisorIsZero(dividend: $numerator);
        }
    }

    public function subtract(string $minuend, string $subtrahend): string
    {
        if (max(strlen($minuend), strlen($subtrahend)) >= self::WIDE_LENGTH) {
            return Signed::of(value: $minuend)->plus(other: Signed::of(value: $subtrahend)->negated())->toText();
        }

        return strval((intval($minuend) - intval($subtrahend)));
    }

    public function remainder(string $numerator, string $denominator): string
    {
        try {
            return max(strlen($numerator), strlen($denominator)) >= self::WIDE_LENGTH
                ? Signed::of(value: $numerator)->remainderBy(divisor: Signed::of(value: $denominator))->toText()
                : strval((intval($numerator) % intval($denominator)));
        } catch (DivisionByZeroError) {
            throw DivisionByZero::becauseDivisorIsZero(dividend: $numerator);
        }
    }

    public function squareRoot(string $radicand): string
    {
        if ($this->compare(left: $radicand, right: self::ZERO) < 0) {
            throw NegativeRoot::becauseRadicandIsNegative(radicand: $radicand);
        }

        if (strlen($radicand) >= self::WIDE_LENGTH) {
            return Signed::of(value: $radicand)->squareRoot()->toText();
        }

        $root = intval(sqrt(floatval($radicand)));

        return strval(($root - intval(($root ** 2) > intval($radicand))));
    }

    public function isAvailable(): bool
    {
        return PHP_INT_SIZE >= self::REQUIRED_INTEGER_SIZE;
    }
}
