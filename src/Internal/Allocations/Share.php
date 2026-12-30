<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Internal\Arithmetic;

use function strlen;

final readonly class Share
{
    private const string ZERO = '0';

    private function __construct(public int|string $floor, public string $remainder)
    {
    }

    public static function of(int|string $total, int|string $numerator): Share
    {
        $floor = Arithmetic::quotient(numerator: $numerator, denominator: $total);
        $remainder = Arithmetic::subtract(
            minuend: $numerator,
            subtrahend: Arithmetic::multiply(left: $floor, right: $total)
        );

        if (Arithmetic::isNegative(value: $remainder)) {
            $floor = Arithmetic::subtract(minuend: $floor, subtrahend: 1);
            $remainder = Arithmetic::add(left: $remainder, right: $total);
        }

        return new Share(
            floor: $floor,
            remainder: str_pad((string)$remainder, strlen((string)$total), self::ZERO, STR_PAD_LEFT)
        );
    }

    public function raised(): int|string
    {
        return Arithmetic::add(left: $this->floor, right: 1);
    }
}
