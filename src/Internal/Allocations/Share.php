<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Calculators;

final readonly class Share
{
    private const string ONE = '1';
    private const string ZERO = '0';
    private const string MINUS = '-';

    private function __construct(public string $floor, public string $remainder)
    {
    }

    public static function of(string $total, string $numerator): Share
    {
        $calculator = Calculators::active();
        $floor = $calculator->quotient(numerator: $numerator, denominator: $total);
        $remainder = $calculator->subtract(
            minuend: $numerator,
            subtrahend: $calculator->multiply(left: $floor, right: $total)
        );

        if (str_starts_with($remainder, self::MINUS)) {
            $floor = $calculator->subtract(minuend: $floor, subtrahend: self::ONE);
            $remainder = $calculator->add(left: $remainder, right: $total);
        }

        return new Share(
            floor: $floor,
            remainder: str_pad($remainder, strlen($total), self::ZERO, STR_PAD_LEFT)
        );
    }

    public function raised(): string
    {
        return Calculators::active()->add(left: $this->floor, right: self::ONE);
    }
}
