<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Calculators;
use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NegativeWeight;
use TinyBlocks\Math\Internal\Decimals\Digits;
use TinyBlocks\Math\Internal\Decimals\Scale;

final readonly class Weights
{
    private const string ZERO = '0';

    /** @param list<string> $units */
    private function __construct(private string $total, private array $units)
    {
    }

    /** @param list<Digits> $weights */
    public static function of(array $weights): Weights
    {
        $common = Scale::zero();

        foreach ($weights as $weight) {
            if ($weight->isNegative()) {
                throw NegativeWeight::becauseWeightIsNegative(weight: $weight->value());
            }

            $common = $common->greatest(other: $weight->scale);
        }

        $total = self::ZERO;
        $units = [];
        $calculator = Calculators::active();

        foreach ($weights as $weight) {
            $aligned = $weight->alignedTo(scale: $common);
            $total = $calculator->add(left: $total, right: $aligned);
            $units[] = $aligned;
        }

        if ($total === self::ZERO) {
            throw DivisionByZero::becauseWeightsSumToZero();
        }

        return new Weights(total: $total, units: $units);
    }

    public function sharesOf(string $amount): Shares
    {
        $calculator = Calculators::active();

        return Shares::of(
            amount: $amount,
            shares: array_map(
                fn(string $weight): Share => Share::of(
                    total: $this->total,
                    numerator: $calculator->multiply(left: $amount, right: $weight)
                ),
                $this->units
            )
        );
    }
}
