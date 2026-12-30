<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NegativeWeight;
use TinyBlocks\Math\Internal\Arithmetic;
use TinyBlocks\Math\Internal\Decimals\Digits;

final readonly class Weights
{
    /** @param list<int|string> $units */
    private function __construct(private int|string $total, private array $units)
    {
    }

    /** @param list<Digits> $weights */
    public static function of(array $weights): Weights
    {
        $total = Digits::from(value: 0);

        foreach ($weights as $weight) {
            if ($weight->isNegative()) {
                throw NegativeWeight::becauseWeightIsNegative(weight: $weight->value());
            }

            $total = $total->plus(other: $weight);
        }

        if ($total->isZero()) {
            throw DivisionByZero::becauseWeightsSumToZero();
        }

        return new Weights(
            total: $total->unscaled,
            units: array_map(
                static fn(Digits $weight): int|string => $weight->alignedTo(scale: $total->scale),
                $weights
            )
        );
    }

    public function sharesOf(int|string $amount): Shares
    {
        return Shares::of(
            amount: $amount,
            shares: array_map(
                fn(int|string $weight): Share => Share::of(
                    total: $this->total,
                    numerator: Arithmetic::multiply(left: $amount, right: $weight)
                ),
                $this->units
            )
        );
    }
}
