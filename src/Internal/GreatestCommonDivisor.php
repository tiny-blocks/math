<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal;

use TinyBlocks\Math\Calculators;

final readonly class GreatestCommonDivisor
{
    private const string ZERO = '0';
    private const int NATIVE_LENGTH = PHP_INT_SIZE === 8 ? 18 : 9;

    public function of(string $left, string $right): string
    {
        $calculator = Calculators::active();

        while (strlen($right) > self::NATIVE_LENGTH) {
            [$left, $right] = [$right, $calculator->remainder(numerator: $left, denominator: $right)];
        }

        if ($right === self::ZERO) {
            return $left;
        }

        $divisor = intval($right);
        $remainder = intval($calculator->remainder(numerator: $left, denominator: $right));

        while ($remainder !== 0) {
            [$divisor, $remainder] = [$remainder, ($divisor % $remainder)];
        }

        return strval($divisor);
    }
}
