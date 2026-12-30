<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Math\Unit;

use Closure;
use InvalidArgumentException;
use TinyBlocks\Math\Calculator;
use TinyBlocks\Math\Internal\Backends\NativeCalculator;

final readonly class CanonicalCalculatorMock implements Calculator
{
    use NativeDelegationMock;

    private const string CANONICAL = '/^(?:0|-?[1-9]\d*)$/D';

    private Closure $canonical;

    public function __construct()
    {
        $this->canonical = static fn(string $operand): string => preg_match(self::CANONICAL, $operand) === 1
            ? $operand
            : throw new InvalidArgumentException(message: $operand);
        $this->delegate = new NativeCalculator();
    }

    public function add(string $left, string $right): string
    {
        return $this->delegate->add(...array_map($this->canonical, [$left, $right]));
    }

    public function compare(string $left, string $right): int
    {
        return $this->delegate->compare(...array_map($this->canonical, [$left, $right]));
    }

    public function multiply(string $left, string $right): string
    {
        return $this->delegate->multiply(...array_map($this->canonical, [$left, $right]));
    }

    public function quotient(string $numerator, string $denominator): string
    {
        return $this->delegate->quotient(...array_map($this->canonical, [$numerator, $denominator]));
    }

    public function subtract(string $minuend, string $subtrahend): string
    {
        return $this->delegate->subtract(...array_map($this->canonical, [$minuend, $subtrahend]));
    }

    public function remainder(string $numerator, string $denominator): string
    {
        return $this->delegate->remainder(...array_map($this->canonical, [$numerator, $denominator]));
    }
}
