<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Internal\Arithmetic;

use function intval;
use function is_int;

final readonly class Shares
{
    private const int NONE = 0;

    /**
     * @param list<int|string> $floors
     * @param list<int|string> $remainders
     */
    private function __construct(
        private array $floors,
        private int $leftover,
        private int $comparison,
        private array $remainders
    ) {
    }

    /** @param list<int|string> $weights */
    public static function of(int|string $total, int|string $amount, array $weights): Shares
    {
        $floors = [];
        $discarded = 0;
        $remainders = [];

        foreach ($weights as $weight) {
            $share = Share::of(total: $total, numerator: Arithmetic::multiply(left: $amount, right: $weight));
            $floors[] = $share->floor;
            $discarded = Arithmetic::add(left: $discarded, right: $share->remainder);
            $remainders[] = $share->remainder;
        }

        return new Shares(
            floors: $floors,
            leftover: intval(Arithmetic::quotient(numerator: $discarded, denominator: $total)),
            comparison: is_int($total) ? SORT_REGULAR : SORT_NATURAL,
            remainders: $remainders
        );
    }

    /** @return array<int, int|string> */
    private function raised(): array
    {
        $floors = $this->floors;
        $remainders = $this->remainders;
        arsort($remainders, $this->comparison);

        foreach (array_slice(array_keys($remainders), 0, $this->leftover) as $position) {
            $floors[$position] = Arithmetic::add(left: $floors[$position], right: 1);
        }

        return $floors;
    }

    /** @return array<int, int|string> */
    public function settled(): array
    {
        return $this->leftover === self::NONE ? $this->floors : $this->raised();
    }
}
