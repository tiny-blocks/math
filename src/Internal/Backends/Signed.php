<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Backends;

final readonly class Signed
{
    private const string ONE = '1';
    private const int ONCE = 1;
    private const string MINUS = '-';
    private const string SET_BIT = '1';

    private Sign $sign;

    private function __construct(Sign $sign, private Magnitude $magnitude)
    {
        $this->sign = $this->magnitude->isZero() ? Sign::Positive : $sign;
    }

    public static function of(string $value): Signed
    {
        return new Signed(
            sign: Sign::of(value: $value),
            magnitude: Magnitude::of(text: ltrim($value, self::MINUS))
        );
    }

    public function plus(Signed $other): Signed
    {
        if ($this->sign === $other->sign) {
            return new Signed(sign: $this->sign, magnitude: $this->magnitude->plus(other: $other->magnitude));
        }

        return match ($this->magnitude->compareTo(other: $other->magnitude)) {
            -1      => new Signed(
                sign: $other->sign,
                magnitude: $other->magnitude->minus(other: $this->magnitude, times: self::ONCE)
            ),
            default => new Signed(
                sign: $this->sign,
                magnitude: $this->magnitude->minus(other: $other->magnitude, times: self::ONCE)
            )
        };
    }

    public function power(int $exponent): Signed
    {
        $power = Signed::of(value: self::ONE);

        foreach (str_split(decbin($exponent)) as $bit) {
            $squared = $power->multipliedBy(other: $power);
            $power = $bit === self::SET_BIT ? $squared->multipliedBy(other: $this) : $squared;
        }

        return $power;
    }

    public function toText(): string
    {
        $template = '%s%s';

        return sprintf($template, $this->sign->token(), $this->magnitude->toText());
    }

    public function negated(): Signed
    {
        return new Signed(sign: $this->sign->times(other: Sign::Negative), magnitude: $this->magnitude);
    }

    public function compareTo(Signed $other): int
    {
        return $this->sign === $other->sign
            ? ($this->sign->value * $this->magnitude->compareTo(other: $other->magnitude))
            : $this->sign->value;
    }

    public function quotientBy(Signed $divisor): Signed
    {
        return new Signed(
            sign: $this->sign->times(other: $divisor->sign),
            magnitude: $this->magnitude->dividedBy(divisor: $divisor->magnitude)->quotient
        );
    }

    public function squareRoot(): Signed
    {
        return new Signed(sign: $this->sign, magnitude: $this->magnitude->squareRoot());
    }

    public function remainderBy(Signed $divisor): Signed
    {
        return new Signed(
            sign: $this->sign,
            magnitude: $this->magnitude->dividedBy(divisor: $divisor->magnitude)->remainder
        );
    }

    public function multipliedBy(Signed $other): Signed
    {
        return new Signed(
            sign: $this->sign->times(other: $other->sign),
            magnitude: $this->magnitude->multipliedBy(other: $other->magnitude)
        );
    }
}
