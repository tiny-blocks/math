<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Internal\Arithmetic;

final readonly class Share
{
    private function __construct(public int|string $floor, public int|string $remainder)
    {
    }

    public static function of(int|string $total, int|string $numerator): Share
    {
        $floor = Arithmetic::quotient(numerator: $numerator, denominator: $total);
        $remainder = Arithmetic::subtract(
            minuend: $numerator,
            subtrahend: Arithmetic::multiply(left: $floor, right: $total)
        );

        return Arithmetic::isNegative(value: $remainder)
            ? new Share(
                floor: Arithmetic::subtract(minuend: $floor, subtrahend: 1),
                remainder: Arithmetic::add(left: $remainder, right: $total)
            )
            : new Share(floor: $floor, remainder: $remainder);
    }

    public function raised(): int|string
    {
        return Arithmetic::add(left: $this->floor, right: 1);
    }
}
