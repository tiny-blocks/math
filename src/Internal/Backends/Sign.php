<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Backends;

enum Sign: int
{
    private const string MINUS = '-';

    case Negative = -1;
    case Positive = 1;

    public static function of(string $value): Sign
    {
        return str_starts_with($value, self::MINUS) ? Sign::Negative : Sign::Positive;
    }

    public function times(Sign $other): Sign
    {
        return $this === $other ? Sign::Positive : Sign::Negative;
    }

    public function token(): string
    {
        return match ($this) {
            Sign::Negative => self::MINUS,
            Sign::Positive => ''
        };
    }
}
