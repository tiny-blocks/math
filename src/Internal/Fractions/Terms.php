<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Fractions;

use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;

final readonly class Terms
{
    private const int PAIR = 2;

    private function __construct(public BigInteger $numerator, public BigInteger $denominator)
    {
    }

    public static function of(string $value, string $separator): Terms
    {
        $terms = explode($separator, $value);

        if (count($terms) !== self::PAIR || in_array('', $terms, true)) {
            throw NumberNotWellFormed::becauseValueIsNotNumeric(value: $value);
        }

        return new Terms(
            numerator: BigInteger::of(value: $terms[0]),
            denominator: BigInteger::of(value: $terms[1])
        );
    }
}
