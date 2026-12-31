<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Fractions;

use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NonTerminatingDecimal;
use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\Internal\Decimals\Digits;
use TinyBlocks\Math\Internal\Decimals\Rounding;
use TinyBlocks\Math\Internal\Decimals\Scale;
use TinyBlocks\Math\Internal\Exponent;
use TinyBlocks\Math\Internal\GreatestCommonDivisor;
use TinyBlocks\Math\RoundingMode;

use function strlen;

final readonly class Fraction
{
    private const string ONE = '1';
    private const string ZERO = '0';
    private const int BITS_PER_DIGIT = 4;
    private const string DIGITS_PRIME_TO_TEN = '1379';

    private function __construct(public int|string $numerator, public int|string $denominator)
    {
    }

    public static function of(int|string $numerator, int|string $denominator): Fraction
    {
        if ($denominator === 0) {
            throw DivisionByZero::becauseDenominatorIsZero(numerator: (string)$numerator);
        }

        $positive = Arithmetic::absolute(value: $denominator);
        $signed = Arithmetic::isNegative(value: $denominator) ? Arithmetic::negated(value: $numerator) : $numerator;
        $divisor = GreatestCommonDivisor::of(left: Arithmetic::absolute(value: $signed), right: $positive);

        if ($divisor === 1) {
            return new Fraction(numerator: $signed, denominator: $positive);
        }

        return new Fraction(
            numerator: Arithmetic::quotient(numerator: $signed, denominator: $divisor),
            denominator: Arithmetic::quotient(numerator: $positive, denominator: $divisor)
        );
    }

    public function plus(Fraction $other): Fraction
    {
        return Fraction::of(
            numerator: Arithmetic::add(
                left: Arithmetic::multiply(left: $this->numerator, right: $other->denominator),
                right: Arithmetic::multiply(left: $other->numerator, right: $this->denominator)
            ),
            denominator: Arithmetic::multiply(left: $this->denominator, right: $other->denominator)
        );
    }

    public function minus(Fraction $other): Fraction
    {
        return $this->plus(other: $other->negated());
    }

    public function power(int $exponent): Fraction
    {
        $bounded = Exponent::of(value: $exponent);
        $base = $exponent < 0 ? $this->reciprocal() : $this;

        return new Fraction(
            numerator: Arithmetic::power(base: $base->numerator, exponent: $bounded->magnitude),
            denominator: Arithmetic::power(base: $base->denominator, exponent: $bounded->magnitude)
        );
    }

    public function isZero(): bool
    {
        return $this->numerator === 0;
    }

    public function negated(): Fraction
    {
        return new Fraction(
            numerator: Arithmetic::negated(value: $this->numerator),
            denominator: $this->denominator
        );
    }

    public function absolute(): Fraction
    {
        return new Fraction(numerator: Arithmetic::absolute(value: $this->numerator), denominator: $this->denominator);
    }

    public function toDigits(int $scale, RoundingMode $roundingMode): Digits
    {
        return Digits::of(
            scale: $scale,
            unscaled: Rounding::quotient(
                numerator: Arithmetic::shifted(value: $this->numerator, places: $scale),
                denominator: $this->denominator,
                roundingMode: $roundingMode
            )
        );
    }

    public function compareTo(Fraction $other): int
    {
        return Arithmetic::compare(
            left: Arithmetic::multiply(left: $this->numerator, right: $other->denominator),
            right: Arithmetic::multiply(left: $other->numerator, right: $this->denominator)
        );
    }

    public function dividedBy(Fraction $other): Fraction
    {
        return Fraction::of(
            numerator: Arithmetic::multiply(left: $this->numerator, right: $other->denominator),
            denominator: Arithmetic::multiply(left: $this->denominator, right: $other->numerator)
        );
    }

    public function isNegative(): bool
    {
        return Arithmetic::isNegative(value: $this->numerator);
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
        return Fraction::of(
            numerator: Arithmetic::multiply(left: $this->numerator, right: $other->numerator),
            denominator: Arithmetic::multiply(left: $this->denominator, right: $other->denominator)
        );
    }

    public function floatQuotient(): ?float
    {
        $longest = max(strlen((string)$this->numerator), strlen((string)$this->denominator));

        return $longest <= PHP_FLOAT_DIG ? (floatval($this->numerator) / floatval($this->denominator)) : null;
    }

    public function toExactDigits(): Digits
    {
        $divisor = (string)$this->denominator;

        if (rtrim($divisor, self::ZERO) === self::ONE) {
            return Digits::of(
                scale: Scale::bounded(value: (strlen($divisor) - 1)),
                unscaled: $this->numerator
            );
        }

        if (!$this->hasTerminatingDecimal()) {
            $template = '%s/%s';

            throw NonTerminatingDecimal::becauseExpansionRepeats(
                fraction: sprintf($template, $this->numerator, $this->denominator)
            );
        }

        $places = (strlen($divisor) * self::BITS_PER_DIGIT);
        $expanded = (string)Arithmetic::quotient(
            numerator: Arithmetic::shifted(value: $this->numerator, places: $places),
            denominator: $this->denominator
        );
        $unscaled = rtrim($expanded, self::ZERO);

        return Digits::of(
            scale: Scale::bounded(value: ($places - (strlen($expanded) - strlen($unscaled)))),
            unscaled: Arithmetic::compact(text: $unscaled)
        );
    }

    public function hasTerminatingDecimal(): bool
    {
        $divisor = (string)$this->denominator;

        if (str_contains(self::DIGITS_PRIME_TO_TEN, substr($divisor, -1))) {
            return $divisor === self::ONE;
        }

        $places = (strlen($divisor) * self::BITS_PER_DIGIT);

        return Arithmetic::remainder(
            numerator: Arithmetic::tenTo(exponent: $places),
            denominator: $this->denominator
        ) === 0;
    }

    public function __serialize(): array
    {
        return ['numerator' => (string)$this->numerator, 'denominator' => (string)$this->denominator];
    }

    public function __unserialize(array $data): void
    {
        $this->numerator = Arithmetic::compact(text: $data['numerator']);
        $this->denominator = Arithmetic::compact(text: $data['denominator']);
    }
}
