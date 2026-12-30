<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Backends;

use function intval;

final readonly class Division
{
    private const int ONCE = 1;
    private const float BELOW = 0.99999999999999;

    private function __construct(public Magnitude $quotient, public Magnitude $remainder)
    {
    }

    public static function of(Magnitude $divisor, Magnitude $dividend): Division
    {
        $size = count($divisor->limbs);
        $limbs = $dividend->limbs;
        $leading = $divisor->leading();
        $quotient = [];
        $remainder = Magnitude::from(limbs: array_splice($limbs, (1 - $size)));

        foreach (array_reverse($limbs) as $limb) {
            $partial = Magnitude::from(limbs: [$limb, ...$remainder->limbs]);
            $unit = (Magnitude::BASE ** (count($partial->limbs) - $size));
            $factor = intval((($partial->leading() / $leading) * $unit * self::BELOW));
            $remainder = $partial->minus(other: $divisor, times: $factor);

            if ($remainder->compareTo(other: $divisor) >= 0) {
                $remainder = $remainder->minus(other: $divisor, times: self::ONCE);
                $factor++;
            }

            $quotient[] = $factor;
        }

        return new Division(quotient: Magnitude::from(limbs: array_reverse($quotient)), remainder: $remainder);
    }

    public static function byLimb(int $divisor, Magnitude $dividend): Division
    {
        $quotient = [];
        $remainder = 0;

        foreach (array_reverse($dividend->limbs) as $limb) {
            $current = (($remainder * Magnitude::BASE) + $limb);
            $quotient[] = intdiv($current, $divisor);
            $remainder = ($current % $divisor);
        }

        return new Division(
            quotient: Magnitude::from(limbs: array_reverse($quotient)),
            remainder: Magnitude::from(limbs: [$remainder])
        );
    }
}
