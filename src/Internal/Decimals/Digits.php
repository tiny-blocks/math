<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\IntegerOverflow;
use TinyBlocks\Math\Internal\Exponent;
use TinyBlocks\Math\Internal\GreatestCommonDivisor;
use TinyBlocks\Math\RoundingMode;

final readonly class Digits
{
    private const string ONE = '1';
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const string POINT = '.';
    private const string PREFIX = '-+0';
    private const int SHORTEST = -1;
    private const array EVEN_DIGITS = ['0', '2', '4', '6', '8'];

    private function __construct(public Scale $scale, public string $unscaled)
    {
    }

    public static function of(Scale $scale, string $unscaled): Digits
    {
        return new Digits(scale: $scale, unscaled: $unscaled);
    }

    public static function from(string|int $value): Digits
    {
        return is_int($value)
            ? new Digits(scale: Scale::zero(), unscaled: (string)$value)
            : new Literal()->toDigits(text: $value);
    }

    public static function tenTo(int $exponent): string
    {
        return Digits::shifted(places: $exponent, unscaled: self::ONE);
    }

    public static function shifted(int $places, string $unscaled): string
    {
        $length = strlen($unscaled);

        return $unscaled === self::ZERO
            ? self::ZERO
            : substr_replace(str_repeat(self::ZERO, ($length + $places)), $unscaled, 0, $length);
    }

    public static function integral(string|int $value): Digits
    {
        $literal = strval($value);

        return strval(intval($literal)) === $literal
            ? new Digits(scale: Scale::zero(), unscaled: $literal)
            : Digits::from(value: $literal)->withoutTrailingZeros();
    }

    public static function fromFloat(float $value): Digits
    {
        $template = '%.*H';

        return Digits::from(value: sprintf($template, self::SHORTEST, $value))->withoutTrailingZeros();
    }

    public static function normalized(string $text): string
    {
        $magnitude = ltrim($text, self::PREFIX);

        return match (true) {
            $magnitude === ''                   => self::ZERO,
            str_starts_with($text, self::MINUS) => substr_replace($magnitude, self::MINUS, 0, 0),
            default                             => $magnitude
        };
    }

    public function fits(Scale $scale): bool
    {
        return $this->isZero()
            || strspn(strrev($this->unscaled), self::ZERO) >= $this->scale->placesFrom(other: $scale);
    }

    public function plus(Digits $other): Digits
    {
        $scale = $this->scale->greatest(other: $other->scale);

        return new Digits(
            scale: $scale,
            unscaled: Calculators::active()->add(
                left: $this->alignedTo(scale: $scale),
                right: $other->alignedTo(scale: $scale)
            )
        );
    }

    public function minus(Digits $other): Digits
    {
        $scale = $this->scale->greatest(other: $other->scale);

        return new Digits(
            scale: $scale,
            unscaled: Calculators::active()->subtract(
                minuend: $this->alignedTo(scale: $scale),
                subtrahend: $other->alignedTo(scale: $scale)
            )
        );
    }

    public function power(int $exponent): Digits
    {
        $bounded = Exponent::of(value: $exponent);

        return new Digits(
            scale: $this->scale->multipliedBy(factor: $bounded->magnitude),
            unscaled: Calculators::active()->power(base: $this->unscaled, exponent: $bounded->magnitude)
        );
    }

    public function toInt(): int
    {
        $integer = intval($this->unscaled);

        if (strval($integer) !== $this->unscaled) {
            throw IntegerOverflow::becauseValueExceedsIntegerRange(value: $this->unscaled);
        }

        return $integer;
    }

    public function value(): string
    {
        if ($this->scale->value === 0) {
            return $this->unscaled;
        }

        $padded = str_pad(ltrim($this->unscaled, self::MINUS), ($this->scale->value + 1), self::ZERO, STR_PAD_LEFT);
        $magnitude = substr_replace($padded, self::POINT, -$this->scale->value, 0);

        return $this->isNegative() ? substr_replace($magnitude, self::MINUS, 0, 0) : $magnitude;
    }

    public function isEven(): bool
    {
        return in_array(substr($this->unscaled, -1), self::EVEN_DIGITS, true);
    }

    public function isZero(): bool
    {
        return $this->unscaled === self::ZERO;
    }

    public function negated(): Digits
    {
        return new Digits(
            scale: $this->scale,
            unscaled: Calculators::active()->subtract(minuend: self::ZERO, subtrahend: $this->unscaled)
        );
    }

    public function absolute(): Digits
    {
        return new Digits(scale: $this->scale, unscaled: ltrim($this->unscaled, self::MINUS));
    }

    public function quotient(Digits $divisor): Digits
    {
        return new Digits(
            scale: $this->scale,
            unscaled: Calculators::active()->quotient(
                numerator: $this->unscaled,
                denominator: $divisor->unscaled
            )
        );
    }

    public function alignedTo(Scale $scale): string
    {
        return $scale->equals(other: $this->scale)
            ? $this->unscaled
            : $this->shiftedBy(places: $scale->placesFrom(other: $this->scale));
    }

    public function compareTo(Digits $other): int
    {
        $scale = $this->scale->greatest(other: $other->scale);

        return Calculators::active()->compare(
            left: $this->alignedTo(scale: $scale),
            right: $other->alignedTo(scale: $scale)
        );
    }

    public function dividedBy(Scale $scale, Digits $divisor, RoundingMode $roundingMode): Digits
    {
        $target = ($scale->value + $divisor->scale->value);
        $widest = max($target, $this->scale->value);
        $dividend = $divisor->isNegative() ? $this->negated() : $this;

        return new Digits(
            scale: $scale,
            unscaled: new Rounding()->quotient(
                numerator: $dividend->shiftedBy(places: ($widest - $this->scale->value)),
                denominator: $divisor->absolute()->shiftedBy(places: ($widest - $target)),
                roundingMode: $roundingMode
            )
        );
    }

    public function remainder(Digits $divisor): Digits
    {
        return new Digits(
            scale: $this->scale,
            unscaled: Calculators::active()->remainder(
                numerator: $this->unscaled,
                denominator: $divisor->unscaled
            )
        );
    }

    public function shiftedBy(int $places): string
    {
        return Digits::shifted(places: $places, unscaled: $this->unscaled);
    }

    public function withScale(Scale $scale, RoundingMode $roundingMode): Digits
    {
        return new Digits(
            scale: $scale,
            unscaled: match ($scale->value <=> $this->scale->value) {
                -1      => new Rounding()->trimmed(
                    value: $this->unscaled,
                    places: $this->scale->placesFrom(other: $scale),
                    roundingMode: $roundingMode
                ),
                default => $this->shiftedBy(places: $scale->placesFrom(other: $this->scale))
            }
        );
    }

    public function isNegative(): bool
    {
        return str_starts_with($this->unscaled, self::MINUS);
    }

    public function squareRoot(): Digits
    {
        return new Digits(scale: $this->scale, unscaled: Calculators::active()->squareRoot(radicand: $this->unscaled));
    }

    public function scaleFactor(): string
    {
        return Digits::tenTo(exponent: $this->scale->value);
    }

    public function integralPart(): string
    {
        return Calculators::active()->quotient(numerator: $this->unscaled, denominator: $this->scaleFactor());
    }

    public function multipliedBy(Digits $other): Digits
    {
        return new Digits(
            scale: $this->scale->plus(other: $other->scale),
            unscaled: Calculators::active()->multiply(left: $this->unscaled, right: $other->unscaled)
        );
    }

    public function withoutTrailingZeros(): Digits
    {
        if ($this->isZero()) {
            return new Digits(scale: Scale::zero(), unscaled: self::ZERO);
        }

        $length = strlen($this->unscaled);
        $removable = min($this->scale->value, ($length - strlen(rtrim($this->unscaled, self::ZERO))));

        return new Digits(
            scale: Scale::of(value: ($this->scale->value - $removable)),
            unscaled: substr($this->unscaled, 0, ($length - $removable))
        );
    }

    public function greatestCommonDivisor(Digits $other): Digits
    {
        return new Digits(
            scale: Scale::zero(),
            unscaled: new GreatestCommonDivisor()->of(
                left: ltrim($this->unscaled, self::MINUS),
                right: ltrim($other->unscaled, self::MINUS)
            )
        );
    }
}
