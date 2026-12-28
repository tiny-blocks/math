<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Fractions;

use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NonTerminatingDecimal;
use TinyBlocks\Math\Internal\Decimals\Digits;
use TinyBlocks\Math\Internal\Decimals\Rounding;
use TinyBlocks\Math\Internal\Decimals\Scale;
use TinyBlocks\Math\Internal\Exponent;
use TinyBlocks\Math\Internal\GreatestCommonDivisor;
use TinyBlocks\Math\RoundingMode;

final readonly class Fraction
{
    private const string ONE = '1';
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const int BITS_PER_DIGIT = 4;
    private const string DIGITS_PRIME_TO_TEN = '1379';

    private function __construct(public string $numerator, public string $denominator)
    {
    }

    public static function of(string $numerator, string $denominator): Fraction
    {
        if ($denominator === self::ZERO) {
            throw DivisionByZero::becauseDenominatorIsZero(numerator: $numerator);
        }

        $calculator = Calculators::active();
        $positive = ltrim($denominator, self::MINUS);
        $signed = $positive === $denominator
            ? $numerator
            : $calculator->subtract(minuend: self::ZERO, subtrahend: $numerator);
        $divisor = new GreatestCommonDivisor()->of(left: ltrim($signed, self::MINUS), right: $positive);

        if ($divisor === self::ONE) {
            return new Fraction(numerator: $signed, denominator: $positive);
        }

        return new Fraction(
            numerator: $calculator->quotient(numerator: $signed, denominator: $divisor),
            denominator: $calculator->quotient(numerator: $positive, denominator: $divisor)
        );
    }

    public function plus(Fraction $other): Fraction
    {
        $calculator = Calculators::active();

        return Fraction::of(
            numerator: $calculator->add(
                left: $calculator->multiply(left: $this->numerator, right: $other->denominator),
                right: $calculator->multiply(left: $other->numerator, right: $this->denominator)
            ),
            denominator: $calculator->multiply(left: $this->denominator, right: $other->denominator)
        );
    }

    public function minus(Fraction $other): Fraction
    {
        return $this->plus(other: $other->negated());
    }

    public function power(int $exponent): Fraction
    {
        $calculator = Calculators::active();
        $bounded = Exponent::of(value: $exponent);
        $base = $exponent < 0 ? $this->reciprocal() : $this;

        return new Fraction(
            numerator: $calculator->power(base: $base->numerator, exponent: $bounded->magnitude),
            denominator: $calculator->power(base: $base->denominator, exponent: $bounded->magnitude)
        );
    }

    public function isZero(): bool
    {
        return $this->numerator === self::ZERO;
    }

    public function negated(): Fraction
    {
        return new Fraction(
            numerator: Calculators::active()->subtract(minuend: self::ZERO, subtrahend: $this->numerator),
            denominator: $this->denominator
        );
    }

    public function absolute(): Fraction
    {
        return new Fraction(numerator: ltrim($this->numerator, self::MINUS), denominator: $this->denominator);
    }

    public function toDigits(Scale $scale, RoundingMode $roundingMode): Digits
    {
        return Digits::of(
            scale: $scale,
            unscaled: new Rounding()->quotient(
                numerator: Digits::shifted(places: $scale->value, unscaled: $this->numerator),
                denominator: $this->denominator,
                roundingMode: $roundingMode
            )
        );
    }

    public function compareTo(Fraction $other): int
    {
        $calculator = Calculators::active();

        return $calculator->compare(
            left: $calculator->multiply(left: $this->numerator, right: $other->denominator),
            right: $calculator->multiply(left: $other->numerator, right: $this->denominator)
        );
    }

    public function dividedBy(Fraction $other): Fraction
    {
        $calculator = Calculators::active();

        return Fraction::of(
            numerator: $calculator->multiply(left: $this->numerator, right: $other->denominator),
            denominator: $calculator->multiply(left: $this->denominator, right: $other->numerator)
        );
    }

    public function isNegative(): bool
    {
        return str_starts_with($this->numerator, self::MINUS);
    }

    public function reciprocal(): Fraction
    {
        if ($this->isZero()) {
            throw DivisionByZero::becauseReciprocalOfZeroIsUndefined();
        }

        return Fraction::of(numerator: $this->denominator, denominator: $this->numerator);
    }

    public function multipliedBy(Fraction $other): Fraction
    {
        $calculator = Calculators::active();

        return Fraction::of(
            numerator: $calculator->multiply(left: $this->numerator, right: $other->numerator),
            denominator: $calculator->multiply(left: $this->denominator, right: $other->denominator)
        );
    }

    public function toExactDigits(): Digits
    {
        if (rtrim($this->denominator, self::ZERO) === self::ONE) {
            return Digits::of(
                scale: Scale::of(value: (strlen($this->denominator) - 1)),
                unscaled: $this->numerator
            );
        }

        if (!$this->hasTerminatingDecimal()) {
            $template = '%s/%s';

            throw NonTerminatingDecimal::becauseExpansionRepeats(
                fraction: sprintf($template, $this->numerator, $this->denominator)
            );
        }

        $places = (strlen($this->denominator) * self::BITS_PER_DIGIT);
        $expanded = Calculators::active()->quotient(
            numerator: Digits::shifted(places: $places, unscaled: $this->numerator),
            denominator: $this->denominator
        );
        $unscaled = rtrim($expanded, self::ZERO);

        return Digits::of(
            scale: Scale::of(value: ($places - (strlen($expanded) - strlen($unscaled)))),
            unscaled: $unscaled
        );
    }

    public function hasTerminatingDecimal(): bool
    {
        if (str_contains(self::DIGITS_PRIME_TO_TEN, substr($this->denominator, -1))) {
            return $this->denominator === self::ONE;
        }

        $places = (strlen($this->denominator) * self::BITS_PER_DIGIT);

        return Calculators::active()->remainder(
            numerator: Digits::tenTo(exponent: $places),
            denominator: $this->denominator
        ) === self::ZERO;
    }
}
