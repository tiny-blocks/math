<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Decimals;

use TinyBlocks\Math\Exceptions\ScaleOutOfRange;

final readonly class Scale
{
    private const int MAXIMUM = 10000;
    private const int MINIMUM = 0;

    private function __construct(public int $value)
    {
    }

    public static function of(int $value): Scale
    {
        return new Scale(value: $value);
    }

    public static function bounded(int $value): int
    {
        if ($value < self::MINIMUM || $value > self::MAXIMUM) {
            throw ScaleOutOfRange::becauseValueIsOutsideBounds(value: $value, maximum: self::MAXIMUM);
        }

        return $value;
    }
}
