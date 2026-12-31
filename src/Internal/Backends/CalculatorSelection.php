<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Backends;

use TinyBlocks\Math\Calculator;
use TinyBlocks\Math\Exceptions\CalculatorNotAvailable;

final readonly class CalculatorSelection
{
    public function resolved(Calculator ...$candidates): Calculator
    {
        return (array_find($candidates, static fn(Calculator $candidate): bool => $candidate->isAvailable())
            ?? throw CalculatorNotAvailable::becauseNoBackendCanRun());
    }

    public function verified(Calculator $calculator): Calculator
    {
        if (!$calculator->isAvailable()) {
            throw CalculatorNotAvailable::becauseExtensionIsMissing(calculator: $calculator::class);
        }

        return $calculator;
    }
}
