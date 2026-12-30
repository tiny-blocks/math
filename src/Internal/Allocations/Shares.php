<?php

declare(strict_types=1);

namespace TinyBlocks\Math\Internal\Allocations;

use TinyBlocks\Math\Internal\Arithmetic;

use function intval;

final readonly class Shares
{
    /** @param list<Share> $shares */
    private function __construct(private array $shares, private int $leftover)
    {
    }

    /** @param list<Share> $shares */
    public static function of(int|string $amount, array $shares): Shares
    {
        $leftover = array_reduce(
            $shares,
            static fn(int|string $carry, Share $share): int|string => Arithmetic::subtract(
                minuend: $carry,
                subtrahend: $share->floor
            ),
            $amount
        );

        return new Shares(shares: $shares, leftover: intval($leftover));
    }

    /** @return list<int|string> */
    public function settled(): array
    {
        $settled = [];
        $remainders = array_column($this->shares, 'remainder');
        arsort($remainders, SORT_STRING);
        $raised = array_slice($remainders, 0, $this->leftover, true);

        foreach ($this->shares as $position => $share) {
            $settled[] = isset($raised[$position]) ? $share->raised() : $share->floor;
        }

        return $settled;
    }
}
