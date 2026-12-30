<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal;

use TinyBlocks\Math\Calculators;

use function intval;
use function is_string;

final readonly class GreatestCommonDivisor
{
    public static function of(int|string $left, int|string $right): int|string
    {
        $calculator = Calculators::active();

        while (is_string($right)) {
            $remainder = $calculator->remainder(numerator: (string)$left, denominator: $right);
            $left = $right;
            $right = Arithmetic::compact(text: $remainder);
        }

        if ($right === 0) {
            return $left;
        }

        $divisor = $right;
        $remainder = intval(Arithmetic::remainder(numerator: $left, denominator: $right));

        while ($remainder !== 0) {
            [$divisor, $remainder] = [$remainder, ($divisor % $remainder)];
        }

        return $divisor;
    }
}
