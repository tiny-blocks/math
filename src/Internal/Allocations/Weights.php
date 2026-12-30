<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NegativeWeight;
use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\Internal\Decimals\Digits;

final readonly class Weights
{
    private const int INTEGRAL = 0;

    /** @param list<int|string> $units */
    private function __construct(private int|string $total, private array $units)
    {
    }

    /** @param list<Digits> $weights */
    public static function of(array $weights): Weights
    {
        $scale = self::INTEGRAL;

        foreach ($weights as $weight) {
            if ($weight->isNegative()) {
                throw NegativeWeight::becauseWeightIsNegative(weight: $weight->value());
            }

            $scale = max($scale, $weight->scale);
        }

        $total = 0;
        $units = [];

        foreach ($weights as $weight) {
            $unit = $weight->alignedTo(scale: $scale);
            $total = Arithmetic::add(left: $total, right: $unit);
            $units[] = $unit;
        }

        return $total === 0
            ? throw DivisionByZero::becauseWeightsSumToZero()
            : new Weights(total: $total, units: $units);
    }

    public function sharesOf(int|string $amount): Shares
    {
        return Shares::of(total: $this->total, amount: $amount, weights: $this->units);
    }
}
