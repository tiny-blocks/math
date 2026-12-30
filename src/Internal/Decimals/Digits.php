<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Exceptions\IntegerOverflow;
use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\Internal\Exponent;
use TinyBlocks\Math\Internal\GreatestCommonDivisor;
use TinyBlocks\Math\RoundingMode;

use function is_int;
use function strlen;

final readonly class Digits
{
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const string POINT = '.';
    private const string PREFIX = '-+0';
    private const int SHORTEST = -1;

    private function __construct(public int $scale, public int|string $unscaled)
    {
    }

    public static function of(int $scale, int|string $unscaled): Digits
    {
        return new Digits(scale: $scale, unscaled: $unscaled);
    }

    public static function from(string|int $value): Digits
    {
        return is_int($value)
            ? new Digits(scale: 0, unscaled: $value)
            : Literal::toDigits(text: $value);
    }

    public static function integral(string|int $value): Digits
    {
        $integer = is_int($value) ? $value : Arithmetic::confirmed(text: $value);

        return is_int($integer)
            ? new Digits(scale: 0, unscaled: $integer)
            : Digits::from(value: $integer)->withoutTrailingZeros();
    }

    public static function fromFloat(float $value): Digits
    {
        $template = '%.*H';

        return Digits::from(value: sprintf($template, self::SHORTEST, $value))->withoutTrailingZeros();
    }

    public static function normalized(string $text): int|string
    {
        $magnitude = ltrim($text, self::PREFIX);

        return Arithmetic::compact(
            text: str_starts_with($text, self::MINUS) ? substr_replace($magnitude, self::MINUS, 0, 0) : $magnitude
        );
    }

    public function fits(int $scale): bool
    {
        return $this->isZero()
            || str_ends_with((string)$this->unscaled, str_repeat(self::ZERO, max(0, ($this->scale - $scale))));
    }

    public function plus(Digits $other): Digits
    {
        $scale = max($this->scale, $other->scale);

        return new Digits(
            scale: $scale,
            unscaled: Arithmetic::add(
                left: $this->alignedTo(scale: $scale),
                right: $other->alignedTo(scale: $scale)
            )
        );
    }

    public function minus(Digits $other): Digits
    {
        $scale = max($this->scale, $other->scale);

        return new Digits(
            scale: $scale,
            unscaled: Arithmetic::subtract(
                minuend: $this->alignedTo(scale: $scale),
                subtrahend: $other->alignedTo(scale: $scale)
            )
        );
    }

    public function power(int $exponent): Digits
    {
        $bounded = Exponent::of(value: $exponent);

        return new Digits(
            scale: Scale::bounded(value: ($this->scale * $bounded->magnitude)),
            unscaled: Arithmetic::power(base: $this->unscaled, exponent: $bounded->magnitude)
        );
    }

    public function value(): string
    {
        $text = (string)$this->unscaled;

        if ($this->scale === 0) {
            return $text;
        }

        $unsigned = ltrim($text, self::MINUS);
        $padded = str_pad($unsigned, ($this->scale + 1), self::ZERO, STR_PAD_LEFT);
        $magnitude = substr_replace($padded, self::POINT, -$this->scale, 0);

        return $unsigned === $text ? $magnitude : substr_replace($magnitude, self::MINUS, 0, 0);
    }

    public function isEven(): bool
    {
        return Arithmetic::isEven(value: $this->unscaled);
    }

    public function isZero(): bool
    {
        return $this->unscaled === 0;
    }

    public function negated(): Digits
    {
        return new Digits(
            scale: $this->scale,
            unscaled: Arithmetic::negated(value: $this->unscaled)
        );
    }

    public function absolute(): Digits
    {
        return new Digits(scale: $this->scale, unscaled: Arithmetic::absolute(value: $this->unscaled));
    }

    public function quotient(Digits $divisor): Digits
    {
        return new Digits(
            scale: $this->scale,
            unscaled: Arithmetic::quotient(
                numerator: $this->unscaled,
                denominator: $divisor->unscaled
            )
        );
    }

    public function alignedTo(int $scale): int|string
    {
        return $scale === $this->scale
            ? $this->unscaled
            : Arithmetic::shifted(value: $this->unscaled, places: ($scale - $this->scale));
    }

    public function compareTo(Digits $other): int
    {
        $scale = max($this->scale, $other->scale);

        return Arithmetic::compare(
            left: $this->alignedTo(scale: $scale),
            right: $other->alignedTo(scale: $scale)
        );
    }

    public function dividedBy(int $scale, Digits $divisor, RoundingMode $roundingMode): Digits
    {
        $target = ($scale + $divisor->scale);
        $widest = max($target, $this->scale);
        $dividend = $divisor->isNegative() ? $this->negated() : $this;

        return new Digits(
            scale: $scale,
            unscaled: Rounding::quotient(
                numerator: Arithmetic::shifted(
                    value: $dividend->unscaled,
                    places: ($widest - $this->scale)
                ),
                denominator: Arithmetic::shifted(
                    value: Arithmetic::absolute(value: $divisor->unscaled),
                    places: ($widest - $target)
                ),
                roundingMode: $roundingMode
            )
        );
    }

    public function remainder(Digits $divisor): Digits
    {
        return new Digits(
            scale: $this->scale,
            unscaled: Arithmetic::remainder(
                numerator: $this->unscaled,
                denominator: $divisor->unscaled
            )
        );
    }

    public function toInteger(): int
    {
        return is_int($this->unscaled)
            ? $this->unscaled
            : throw IntegerOverflow::becauseValueExceedsIntegerRange(value: $this->unscaled);
    }

    public function withScale(int $scale, RoundingMode $roundingMode): Digits
    {
        return new Digits(
            scale: $scale,
            unscaled: $scale < $this->scale
                ? Rounding::trimmed(
                    value: $this->unscaled,
                    places: ($this->scale - $scale),
                    roundingMode: $roundingMode
                )
                : Arithmetic::shifted(value: $this->unscaled, places: ($scale - $this->scale))
        );
    }

    public function isNegative(): bool
    {
        return Arithmetic::isNegative(value: $this->unscaled);
    }

    public function squareRoot(): Digits
    {
        return new Digits(scale: $this->scale, unscaled: Arithmetic::squareRoot(radicand: $this->unscaled));
    }

    public function scaleFactor(): int|string
    {
        return Arithmetic::tenTo(exponent: $this->scale);
    }

    public function integralPart(): int|string
    {
        return Arithmetic::quotient(numerator: $this->unscaled, denominator: $this->scaleFactor());
    }

    public function multipliedBy(Digits $other): Digits
    {
        return new Digits(
            scale: Scale::bounded(value: ($this->scale + $other->scale)),
            unscaled: Arithmetic::multiply(left: $this->unscaled, right: $other->unscaled)
        );
    }

    public function withoutTrailingZeros(): Digits
    {
        if ($this->isZero()) {
            return new Digits(scale: 0, unscaled: 0);
        }

        $text = (string)$this->unscaled;
        $length = strlen($text);
        $removable = min($this->scale, ($length - strlen(rtrim($text, self::ZERO))));

        return new Digits(
            scale: ($this->scale - $removable),
            unscaled: Arithmetic::compact(text: substr($text, 0, ($length - $removable)))
        );
    }

    public function greatestCommonDivisor(Digits $other): Digits
    {
        return new Digits(
            scale: 0,
            unscaled: GreatestCommonDivisor::of(
                left: Arithmetic::absolute(value: $this->unscaled),
                right: Arithmetic::absolute(value: $other->unscaled)
            )
        );
    }

    /** @return array{scale: Scale, unscaled: string} */
    public function __serialize(): array
    {
        return ['scale' => Scale::of(value: $this->scale), 'unscaled' => (string)$this->unscaled];
    }

    /** @param array{scale: Scale, unscaled: string} $data */
    public function __unserialize(array $data): void
    {
        $this->scale = $data['scale']->value;
        $this->unscaled = Arithmetic::compact(text: $data['unscaled']);
    }
}
