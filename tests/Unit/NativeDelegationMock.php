<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use TinyBlocks\Math\Internal\Backends\NativeCalculator;

trait NativeDelegationMock
{
    private readonly NativeCalculator $delegate;

    public function power(string $base, int $exponent): string
    {
        return $this->delegate->power(base: $base, exponent: $exponent);
    }

    public function squareRoot(string $radicand): string
    {
        return $this->delegate->squareRoot(radicand: $radicand);
    }

    public function isAvailable(): bool
    {
        return $this->delegate->isAvailable();
    }
}
