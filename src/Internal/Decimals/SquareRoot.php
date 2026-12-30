<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\RoundingMode;

final readonly class SquareRoot
{
    public static function of(int $scale, Digits $radicand, RoundingMode $roundingMode): Digits
    {
        $places = (($scale * 2) - $radicand->scale);
        $missing = max(0, -$places);
        $quadruple = Arithmetic::shifted(
            value: Arithmetic::multiply(left: 4, right: $radicand->unscaled),
            places: max(0, $places)
        );
        $doubled = Arithmetic::squareRoot(radicand: Arithmetic::shortened(value: $quadruple, places: $missing));
        $square = Arithmetic::multiply(left: $doubled, right: $doubled);
        $isExact = Arithmetic::shifted(value: $square, places: $missing) === $quadruple;
        $reachesHalf = !Arithmetic::isEven(value: $doubled);
        $passesHalf = $reachesHalf && !$isExact;
        $whole = Arithmetic::quotient(numerator: $doubled, denominator: 2);

        if ($isExact && !$reachesHalf) {
            return Digits::of(scale: $scale, unscaled: $whole);
        }

        return Digits::of(
            scale: $scale,
            unscaled: Rounding::nearest(
                whole: $whole,
                comparison: ($passesHalf <=> !$reachesHalf),
                isNegative: false,
                roundingMode: $roundingMode
            )
        );
    }
}
