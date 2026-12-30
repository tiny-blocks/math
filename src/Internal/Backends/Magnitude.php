<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Backends;

use DivisionByZeroError;

use function floatval;
use function intval;
use function strlen;

final readonly class Magnitude
{
    public const int BASE = 1000000000;

    private const int HALF = 2;
    private const string LIMB = '%09d';
    private const string UNIT = '1';
    private const string ZERO = '0';
    private const float ABOVE = 1.000000000000001;
    private const float NO_FRACTION = 0.0;
    private const int ROOT_MARGIN = 2;
    private const int DIGITS_PER_LIMB = 9;

    /** @param list<int> $limbs */
    private function __construct(public array $limbs)
    {
    }

    public static function of(string $text): Magnitude
    {
        $length = strlen($text);
        $width = (($length + self::DIGITS_PER_LIMB) - ($length % self::DIGITS_PER_LIMB));
        $padded = str_pad($text, $width, self::ZERO, STR_PAD_LEFT);

        return Magnitude::from(
            limbs: array_reverse(array_map(intval(...), str_split($padded, self::DIGITS_PER_LIMB)))
        );
    }

    /** @param list<int> $limbs */
    public static function from(array $limbs): Magnitude
    {
        while (array_last($limbs) === 0) {
            array_pop($limbs);
        }

        return new Magnitude(limbs: $limbs);
    }

    public function plus(Magnitude $other): Magnitude
    {
        $limbs = [];
        $carry = 0;

        foreach (array_pad($this->limbs, count($other->limbs), 0) as $index => $limb) {
            $sum = ($carry + $limb + ($other->limbs[$index] ?? 0));
            $limbs[] = ($sum % self::BASE);
            $carry = intdiv($sum, self::BASE);
        }

        return Magnitude::from(limbs: [...$limbs, $carry]);
    }

    public function minus(Magnitude $other, int $times): Magnitude
    {
        $limbs = [];
        $borrow = 0;

        foreach ($this->limbs as $index => $limb) {
            $difference = (($limb - (($other->limbs[$index] ?? 0) * $times)) - $borrow);
            $borrow = intdiv(((self::BASE - 1) - $difference), self::BASE);
            $limbs[] = ($difference + ($borrow * self::BASE));
        }

        return Magnitude::from(limbs: $limbs);
    }

    public function isZero(): bool
    {
        return $this->limbs === [];
    }

    public function toText(): string
    {
        if ($this->isZero()) {
            return self::ZERO;
        }

        $template = str_repeat(self::LIMB, count($this->limbs));

        return ltrim(vsprintf($template, array_reverse($this->limbs)), self::ZERO);
    }

    public function leading(): float
    {
        $leading = self::NO_FRACTION;

        foreach ($this->limbs as $limb) {
            $leading = ($limb + ($leading / self::BASE));
        }

        return $leading;
    }

    public function compareTo(Magnitude $other): int
    {
        return (array_reverse($this->limbs) <=> array_reverse($other->limbs));
    }

    public function dividedBy(Magnitude $divisor): Division
    {
        return match (count($divisor->limbs)) {
            0       => throw new DivisionByZeroError(),
            1       => Division::byLimb(divisor: $divisor->limbs[0], dividend: $this),
            default => Division::of(divisor: $divisor, dividend: $this)
        };
    }

    public function squareRoot(): Magnitude
    {
        $text = $this->toText();
        $estimate = (sqrt(floatval($text)) * self::ABOVE);
        $template = '%.0F';
        $root = Magnitude::of(
            text: is_finite($estimate)
                ? sprintf($template, $estimate)
                : str_pad(self::UNIT, (intdiv(strlen($text), self::HALF) + self::ROOT_MARGIN), self::ZERO)
        );

        while ($root->multipliedBy(other: $root)->compareTo(other: $this) > 0) {
            $root = $root->plus(other: $this->dividedBy(divisor: $root)->quotient)
                ->dividedBy(divisor: Magnitude::from(limbs: [self::HALF]))
                ->quotient;
        }

        return $root;
    }

    public function multipliedBy(Magnitude $other): Magnitude
    {
        $limbs = array_fill(0, (count($this->limbs) + count($other->limbs)), 0);
        $multipliers = array_pad($other->limbs, (count($other->limbs) + 1), 0);

        foreach ($this->limbs as $left => $multiplicand) {
            $carry = 0;

            foreach ($multipliers as $right => $multiplier) {
                $product = ($limbs[($left + $right)] + ($multiplicand * $multiplier) + $carry);
                $limbs[($left + $right)] = ($product % self::BASE);
                $carry = intdiv($product, self::BASE);
            }
        }

        return Magnitude::from(limbs: $limbs);
    }
}
